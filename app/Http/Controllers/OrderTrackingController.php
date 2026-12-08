<?php

namespace App\Http\Controllers;

use Throwable;
use App\Http\Requests\TrackOrderRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

/**
 * Cek pesanan publik: nomor order + 4 digit terakhir HP (PRD §4.6).
 *
 * Perlindungan utama tetap rate limit (10/menit per IP, 10/jam per nomor order,
 * lihat AppServiceProvider). Penyaring bot tidak terlihat pengguna dan tanpa query:
 * - field jebakan `website` yang disembunyikan, manusia tidak mengisinya;
 * - token waktu terenkripsi: form yang dikirim < 2 detik setelah dibuka = bot.
 */
class OrderTrackingController extends Controller
{
    private const MIN_SECONDS = 2;

    public function show(): View
    {
        return view('frontend.cek_pesanan', ['formToken' => $this->formToken()]);
    }

    public function search(TrackOrderRequest $request): View|RedirectResponse
    {
        if ($this->looksLikeBot($request)) {
            return back()->withInput($request->only('order_no'))
                ->with('error', 'Permintaan tidak bisa diproses. Muat ulang halaman, lalu coba lagi.');
        }

        $order = Order::with(['orderItems', 'payments', 'identityDocument', 'user:id,name,phone'])
            ->where('order_no', $request->validated('order_no'))
            ->first();

        // Bandingkan 4 digit di PHP (bukan LIKE) dengan perbandingan waktu-konstan
        $phone = (string) $order?->user?->phone;
        if (! $order || strlen($phone) < 4 || ! hash_equals(substr($phone, -4), $request->validated('phone_last_4'))) {
            return back()->withInput($request->only('order_no', 'phone_last_4'))
                ->with('error', 'Pesanan tidak ditemukan atau 4 digit nomor HP tidak cocok. Mohon periksa kembali.');
        }

        return view('frontend.cek_pesanan', ['searchedOrder' => $order, 'formToken' => $this->formToken()]);
    }

    private function formToken(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    private function looksLikeBot(TrackOrderRequest $request): bool
    {
        if (filled($request->input('website'))) {
            return true;
        }

        try {
            $openedAt = (int) Crypt::decryptString((string) $request->input('form_token'));
        } catch (Throwable) {
            return true;
        }

        return now()->timestamp - $openedAt < self::MIN_SECONDS;
    }
}
