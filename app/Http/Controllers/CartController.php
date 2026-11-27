<?php

namespace App\Http\Controllers;

use App\Exceptions\CartException;
use App\Http\Requests\AddToCartRequest;
use App\Http\Requests\ApplyPromoRequest;
use App\Models\Bundle;
use App\Models\Item;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Keranjang sewa & beli + kode promo (PRD FR-04). */
class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index(Request $request): View
    {
        $this->cart->restoreFor($request->user());
        $this->cart->refresh();

        return view('frontend.cart', [
            'cartRental' => $this->cart->rental(),
            'cartSale' => $this->cart->sale(),
        ]);
    }

    public function add(AddToCartRequest $request): JsonResponse|RedirectResponse
    {
        $data = $request->validated();

        try {
            if ($data['type'] === CartService::RENTAL) {
                $product = ! empty($data['bundle_id'])
                    ? Bundle::where('is_active', true)->findOrFail($data['bundle_id'])
                    : Item::where('is_active', true)->where('type', 'rental')->findOrFail($data['item_id']);

                $this->cart->addRental($product, (int) $data['qty'], $data['start_date'], $data['end_date']);
                $message = 'Berhasil ditambahkan ke keranjang sewa!';
            } else {
                $item = Item::where('is_active', true)->where('type', 'sale')->findOrFail($data['item_id']);
                $this->cart->addSale($item, (int) $data['qty']);
                $message = 'Berhasil ditambahkan ke keranjang pembelian!';
            }
        } catch (CartException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        return $this->respond($request, true, $message, 200, ['totalCart' => $this->cart->count()]);
    }

    public function remove(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([CartService::RENTAL, CartService::SALE])],
            'key' => ['required', 'string', 'max:100'],
        ]);

        $this->cart->remove($data['type'], $data['key']);

        return redirect()->route('cart')->with('success', 'Item berhasil dihapus dari keranjang.');
    }

    public function clear(): RedirectResponse
    {
        $this->cart->clear();

        return redirect()->route('cart')->with('success', 'Keranjang telah dikosongkan.');
    }

    public function applyPromo(ApplyPromoRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $promo = $this->cart->applyPromo($request->validated('promo_code'));
        } catch (CartException $e) {
            return $this->respond($request, false, $e->getMessage(), 422);
        }

        $subtotal = $this->cart->subtotal();

        return $this->respond($request, true, "Kode promo berhasil digunakan: {$promo['desc']}.", 200, [
            'promo' => $promo,
            'discount_amount' => $promo['discount_amount'],
            'subtotal' => $subtotal,
            'final_total' => max(0, $subtotal - $promo['discount_amount']),
        ]);
    }

    public function removePromo(Request $request): JsonResponse|RedirectResponse
    {
        $this->cart->removePromo();
        $subtotal = $this->cart->subtotal();

        return $this->respond($request, true, 'Kode promo berhasil dihapus.', 200, [
            'subtotal' => $subtotal,
            'final_total' => $subtotal,
        ]);
    }
}
