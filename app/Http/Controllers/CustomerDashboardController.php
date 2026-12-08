<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Services\CartService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Dashboard pelanggan: keranjang, pesanan berjalan (termasuk unggah KTP), dan riwayat.
 * Semua data diambil dari relasi user yang sedang login, jadi pelanggan
 * tidak pernah melihat transaksi orang lain.
 */
class CustomerDashboardController extends Controller
{
    private const ACTIVE = [
        OrderStatus::MenungguVerifikasi,
        OrderStatus::Dibooking,
        OrderStatus::Dibayar,
        OrderStatus::SedangDisewa,
    ];

    public function __invoke(Request $request, CartService $cart): View
    {
        $user = $request->user();
        $active = array_map(fn (OrderStatus $s) => $s->value, self::ACTIVE);

        $activeOrders = $user->orders()
            ->whereIn('status', $active)
            ->with(['orderItems', 'payments', 'identityDocument'])
            ->orderBy('start_date')
            ->latest('id')
            ->get();

        $history = $user->orders()
            ->whereNotIn('status', $active)
            ->with(['orderItems', 'payments'])
            ->latest('id')
            ->paginate(10, pageName: 'riwayat')
            ->withQueryString();

        $cartLines = [
            CartService::RENTAL => $cart->lines(CartService::RENTAL),
            CartService::SALE => $cart->lines(CartService::SALE),
        ];

        $tab = $request->query('tab') === 'riwayat' || $request->has('riwayat') ? 'riwayat' : 'berlangsung';

        return view('frontend.dashboard', [
            'tab' => $tab,
            'activeOrders' => $activeOrders,
            'needsKtp' => $activeOrders->filter->acceptsKtpUpload()->values(),
            'history' => $history,
            'cartLines' => $cartLines,
            'cartTotals' => [
                CartService::RENTAL => $cart->subtotal(CartService::RENTAL),
                CartService::SALE => $cart->subtotal(CartService::SALE),
            ],
        ]);
    }
}
