<?php

namespace App\Http\Controllers;

use App\Exceptions\CartException;
use App\Http\Requests\CheckoutRequest;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Checkout per jenis order (PRD §4.1 & §4.2): /checkout?type=rental atau /checkout?type=sale.
 * Satu checkout = satu order. Keranjang jenis lain tetap tersimpan untuk checkout berikutnya.
 */
class CheckoutController extends Controller
{
    public function __construct(
        private CartService $cart,
        private CheckoutService $checkout,
    ) {}

    public function show(Request $request): View|RedirectResponse
    {
        $this->cart->restoreFor($request->user());
        $this->cart->refresh();

        if ($this->cart->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        $type = $request->query('type');
        if (! in_array($type, [CartService::RENTAL, CartService::SALE], true) || $this->cart->isEmpty($type)) {
            $type = $this->cart->isEmpty(CartService::RENTAL) ? CartService::SALE : CartService::RENTAL;
        }

        $cartItems = $this->cart->lines($type);
        $subtotal = $this->cart->subtotal($type);
        $discountAmount = $this->cart->discount($type);
        $totalAfterDiscount = max(0, $subtotal - $discountAmount);

        return view('frontend.checkout', compact('type', 'cartItems', 'subtotal', 'discountAmount', 'totalAfterDiscount'));
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $data = $request->validated();

        try {
            $order = $this->checkout->place(
                $request->user(),
                $data['type'],
                $data['payment_kind'],
                $data['payment_method'],
                $request->file('proof'),
            );
        } catch (CartException $e) {
            return redirect()->route('cart')->with('error', $e->getMessage());
        }

        return redirect()->away($this->checkout->whatsappUrl($order->loadMissing('user')));
    }
}
