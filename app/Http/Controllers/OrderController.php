<?php

namespace App\Http\Controllers;

use App\Http\Requests\UploadKtpRequest;
use App\Models\Order;
use App\Services\KtpStorage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** Pesanan milik pelanggan (PRD FR-08, FR-09, FR-16). Otorisasi lewat OrderPolicy di route. */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()
            ->with(['orderItems', 'payments'])
            ->latest()
            ->paginate(10);

        return view('frontend.pesanan_saya', compact('orders'));
    }

    public function show(Order $order): View
    {
        $order->load(['orderItems', 'payments', 'identityDocument', 'user']);

        return view('frontend.detail_pesanan', compact('order'));
    }

    public function uploadKtp(UploadKtpRequest $request, Order $order, KtpStorage $ktp): RedirectResponse
    {
        $ktp->store($order, $request->file('ktp'));

        return back()->with('success', 'Foto KTP berhasil diunggah! Admin akan mencocokkannya dengan KTP asli Anda.');
    }

    public function nota(Order $order): Response
    {
        $order->load(['orderItems', 'payments', 'user', 'identityDocument']);

        return Pdf::loadView('pdf.nota', compact('order'))->stream('Nota-'.$order->order_no.'.pdf');
    }
}
