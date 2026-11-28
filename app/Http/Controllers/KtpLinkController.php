<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadKtpRequest;
use App\Models\Order;
use App\Services\KtpStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Unggah KTP lewat QR di meja kasir (PRD §4.4 skenario B). Pelanggan walk-in sering
 * tidak punya akun, jadi aksesnya memakai tautan bertanda tangan yang kedaluwarsa,
 * bukan login. Isi tautan hanya nomor order; tanda tangan mencegah tebak-tebakan.
 */
class KtpLinkController extends Controller
{
    public const VALID_MINUTES = 30;

    public static function urlFor(Order $order): string
    {
        return URL::temporarySignedRoute('ktp.link', now()->addMinutes(self::VALID_MINUTES), $order->order_no);
    }

    public function show(Order $order): View
    {
        $order->load('identityDocument', 'user:id,name');

        return view('frontend.ktp_link', ['order' => $order]);
    }

    public function store(Request $request, Order $order, KtpStorage $ktp): RedirectResponse
    {
        abort_unless($order->acceptsKtpUpload(), 403);

        $rules = new UploadKtpRequest;
        $request->validate($rules->rules(), $rules->messages());

        $ktp->store($order, $request->file('ktp'));

        return redirect()->to($request->fullUrl())
            ->with('success', 'Foto KTP terkirim. Kasir akan mencocokkannya dengan KTP asli Anda.');
    }
}
