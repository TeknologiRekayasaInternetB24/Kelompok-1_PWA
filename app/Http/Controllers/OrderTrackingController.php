<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrackOrderRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/** Cek pesanan publik: nomor order + 4 digit terakhir HP + captcha (PRD §4.6). */
class OrderTrackingController extends Controller
{
    public function show(): View
    {
        if (! session()->has('tracking_num1')) {
            $this->newChallenge();
        }

        return view('frontend.cek_pesanan');
    }

    public function search(TrackOrderRequest $request): View|RedirectResponse
    {
        $expected = (int) session('tracking_num1') + (int) session('tracking_num2');
        $hasChallenge = session()->has('tracking_num1');

        // Challenge selalu diganti setiap percobaan (tidak bisa dipakai ulang)
        $this->newChallenge();

        if (! $hasChallenge || (int) $request->validated('captcha_answer') !== $expected) {
            return back()->withInput($request->except('captcha_answer'))
                ->with('error', 'Verifikasi keamanan (jawaban penjumlahan) salah. Silakan coba lagi.');
        }

        $order = Order::with(['orderItems', 'payments', 'identityDocument', 'user:id,name,phone'])
            ->where('order_no', $request->validated('order_no'))
            ->first();

        // Bandingkan 4 digit di PHP (bukan LIKE) dengan perbandingan waktu-konstan
        $phone = (string) $order?->user?->phone;
        if (! $order || strlen($phone) < 4 || ! hash_equals(substr($phone, -4), $request->validated('phone_last_4'))) {
            return back()->withInput($request->except('captcha_answer'))
                ->with('error', 'Pesanan tidak ditemukan atau 4 digit nomor HP tidak cocok. Mohon periksa kembali.');
        }

        return view('frontend.cek_pesanan', ['searchedOrder' => $order]);
    }

    private function newChallenge(): void
    {
        session([
            'tracking_num1' => random_int(2, 9),
            'tracking_num2' => random_int(2, 9),
        ]);
    }
}
