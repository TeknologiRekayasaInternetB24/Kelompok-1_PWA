<?php

namespace App\Services;

use App\Exceptions\CartException;
use App\Models\Bundle;
use App\Models\Cart;
use App\Models\Item;
use App\Models\PromoCode;
use App\Models\User;
use App\Support\RentalPeriod;
use Illuminate\Support\Facades\Auth;

/**
 * Keranjang sewa & beli (PRD §4.1–4.2).
 *
 * - Disimpan di session (cart_rental, cart_sale, applied_promo) dan dicerminkan ke tabel `carts`
 *   agar pulih setelah logout/login.
 * - Harga di keranjang hanya untuk tampilan; harga final selalu dihitung ulang dari database
 *   (refresh() dan CheckoutService).
 * - Promo hanya disimpan kodenya; potongan dihitung ulang setiap kali keranjang berubah.
 */
class CartService
{
    public const RENTAL = 'rental';

    public const SALE = 'sale';

    public function __construct(private StockService $stock) {}

    // ---------------------------------------------------------------- baca

    public function lines(string $type): array
    {
        return (array) session($this->sessionKey($type), []);
    }

    public function rental(): array
    {
        return $this->lines(self::RENTAL);
    }

    public function sale(): array
    {
        return $this->lines(self::SALE);
    }

    public function isEmpty(?string $type = null): bool
    {
        return $type ? $this->lines($type) === [] : ($this->rental() === [] && $this->sale() === []);
    }

    public function count(): int
    {
        return count($this->rental()) + count($this->sale());
    }

    public function subtotal(?string $type = null): float
    {
        $types = $type ? [$type] : [self::RENTAL, self::SALE];
        $total = 0;
        foreach ($types as $t) {
            foreach ($this->lines($t) as $line) {
                $total += self::lineTotal($line);
            }
        }

        return $total;
    }

    public static function lineTotal(array $line): float
    {
        return (float) $line['price'] * (int) $line['qty'] * (int) ($line['duration'] ?? 1);
    }

    // ---------------------------------------------------------------- tulis

    /** @throws CartException */
    public function addRental(Item|Bundle $product, int $qty, string $start, string $end): void
    {
        $lines = $this->rental();

        // PRD §4.2: satu order hanya satu jenis & satu rentang sewa.
        $existing = collect($lines)->first();
        if ($existing && ($existing['start_date'] !== $start || $existing['end_date'] !== $end)) {
            throw new CartException(sprintf(
                'Keranjang sewa Anda memakai tanggal %s s/d %s. Satu pesanan sewa hanya boleh satu rentang tanggal — selesaikan/hapus keranjang sewa terlebih dahulu untuk tanggal lain.',
                $existing['start_date'],
                $existing['end_date'],
            ));
        }

        $isBundle = $product instanceof Bundle;
        $key = ($isBundle ? 'bundle_' : 'item_').$product->id.'_'.$start.'_'.$end;
        $qty += $lines[$key]['qty'] ?? 0;
        $available = $isBundle
            ? $this->stock->availableForBundle($product, $start, $end)
            : $this->stock->availableForItem($product, $start, $end);

        if ($available < $qty) {
            throw new CartException("Stok {$product->name} tidak mencukupi untuk rentang tanggal tersebut (tersedia: {$available}).");
        }

        $lines[$key] = [
            'kind' => $isBundle ? 'bundle' : 'item',
            'bundle_id' => $isBundle ? $product->id : null,
            'item_id' => $isBundle ? null : $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'qty' => $qty,
            'start_date' => $start,
            'end_date' => $end,
            'duration' => RentalPeriod::daysBetween($start, $end),
        ];

        $this->put(self::RENTAL, $lines);
    }

    /** @throws CartException */
    public function addSale(Item $item, int $qty): void
    {
        $lines = $this->sale();
        $key = 'sale_'.$item->id;
        $newQty = ($lines[$key]['qty'] ?? 0) + $qty;

        if ($item->stock_total < $newQty) {
            throw new CartException("Stok barang {$item->name} tidak mencukupi (sisa: {$item->stock_total}).");
        }

        $lines[$key] = [
            'kind' => 'item',
            'item_id' => $item->id,
            'bundle_id' => null,
            'name' => $item->name,
            'price' => (float) $item->price,
            'qty' => $newQty,
        ];

        $this->put(self::SALE, $lines);
    }

    public function remove(string $type, string $key): void
    {
        $lines = $this->lines($type);
        unset($lines[$key]);
        $this->put($type, $lines);
    }

    public function clear(?string $type = null): void
    {
        foreach ($type ? [$type] : [self::RENTAL, self::SALE] as $t) {
            session()->forget($this->sessionKey($t));
        }

        if ($this->isEmpty()) {
            session()->forget('applied_promo');
        }

        $this->syncPromo();
        $this->persist();
    }

    /**
     * Samakan nama & harga dengan database, buang baris yang produknya sudah tidak aktif.
     * Dipanggil sebelum menampilkan keranjang/checkout.
     */
    public function refresh(): void
    {
        foreach ([self::RENTAL, self::SALE] as $type) {
            $lines = $this->lines($type);
            if ($lines === []) {
                continue;
            }

            $items = Item::whereIn('id', array_filter(array_column($lines, 'item_id')))->where('is_active', true)->get()->keyBy('id');
            $bundles = Bundle::whereIn('id', array_filter(array_column($lines, 'bundle_id')))->where('is_active', true)->get()->keyBy('id');

            foreach ($lines as $key => $line) {
                $product = $line['bundle_id'] ? $bundles->get($line['bundle_id']) : $items->get($line['item_id']);
                $validType = $product && ($product instanceof Bundle || $product->type === $type);

                if (! $validType) {
                    unset($lines[$key]);

                    continue;
                }

                $lines[$key]['name'] = $product->name;
                $lines[$key]['price'] = (float) $product->price;
            }

            session([$this->sessionKey($type) => $lines]);
        }

        $this->syncPromo();
        $this->persist();
    }

    // ---------------------------------------------------------------- promo

    /** @throws CartException */
    public function applyPromo(string $code): array
    {
        $promo = PromoCode::findUsable($code);
        $subtotal = $this->subtotal();

        if (! $promo || $promo->discountFor($subtotal) === 0) {
            throw new CartException('Kode promo tidak valid, sudah kedaluwarsa, atau belum memenuhi minimal belanja.');
        }

        session(['applied_promo' => $this->promoPayload($promo, $subtotal)]);
        $this->persist();

        return session('applied_promo');
    }

    public function removePromo(): void
    {
        session()->forget('applied_promo');
        $this->persist();
    }

    public function promo(): ?PromoCode
    {
        $code = session('applied_promo.code');

        return $code ? PromoCode::findUsable($code) : null;
    }

    public function discount(?string $type = null): int
    {
        return $this->promo()?->discountFor($this->subtotal($type)) ?? 0;
    }

    /** Hitung ulang potongan; hapus promo yang tidak lagi berlaku. */
    public function syncPromo(): void
    {
        if (! session()->has('applied_promo')) {
            return;
        }

        $promo = $this->promo();
        $subtotal = $this->subtotal();

        if (! $promo || $promo->discountFor($subtotal) === 0) {
            session()->forget('applied_promo');

            return;
        }

        session(['applied_promo' => $this->promoPayload($promo, $subtotal)]);
    }

    private function promoPayload(PromoCode $promo, float $subtotal): array
    {
        return [
            'code' => $promo->code,
            'desc' => $promo->label(),
            'discount_amount' => $promo->discountFor($subtotal),
        ];
    }

    // ---------------------------------------------------------------- persistensi

    /** Gabungkan keranjang tersimpan di database dengan keranjang session (saat login / membuka keranjang). */
    public function restoreFor(User $user): void
    {
        $saved = Cart::where('user_id', $user->id)->first();

        if ($saved) {
            session([
                'cart_rental' => array_merge($saved->rental_items ?? [], $this->rental()),
                'cart_sale' => array_merge($saved->sale_items ?? [], $this->sale()),
            ]);

            if (! session()->has('applied_promo') && $saved->applied_promo) {
                session(['applied_promo' => $saved->applied_promo]);
            }
        }

        $this->persist($user);
    }

    public function persist(?User $user = null): void
    {
        $user ??= Auth::user();
        if (! $user) {
            return;
        }

        if ($this->isEmpty()) {
            Cart::where('user_id', $user->id)->delete();

            return;
        }

        Cart::updateOrCreate(
            ['user_id' => $user->id],
            [
                'rental_items' => $this->rental(),
                'sale_items' => $this->sale(),
                'applied_promo' => session('applied_promo'),
            ],
        );
    }

    private function put(string $type, array $lines): void
    {
        session([$this->sessionKey($type) => $lines]);
        $this->syncPromo();
        $this->persist();
    }

    private function sessionKey(string $type): string
    {
        return $type === self::RENTAL ? 'cart_rental' : 'cart_sale';
    }
}
