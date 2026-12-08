<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CartException;
use App\Models\Bundle;
use App\Models\Item;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\Setting;
use App\Models\User;
use App\Support\RentalPeriod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Checkout online (PRD §4.1 langkah 5–6 dan §4.2).
 *
 * Aturan:
 * - Satu order = satu jenis (sewa ATAU beli). Keranjang jenis lain tetap tersimpan.
 * - Sewa: satu rentang tanggal; bayar penuh atau DP 50%.
 * - Beli: wajib bayar penuh.
 * - Harga, stok, diskon, DP dihitung ulang di server di dalam transaksi + lock.
 */
class CheckoutService
{
    public function __construct(
        private CartService $cart,
        private StockService $stock,
    ) {}

    /** @throws CartException */
    public function place(User $user, string $type, string $paymentKind, string $method, UploadedFile $proof): Order
    {
        $lines = array_values($this->cart->lines($type));
        if ($lines === []) {
            throw new CartException('Keranjang Anda kosong.');
        }

        if ($type === CartService::SALE) {
            $paymentKind = 'penuh';
        }

        [$start, $end] = $type === CartService::RENTAL ? $this->singlePeriod($lines) : [null, null];
        $promoCode = session('applied_promo.code');

        // Simpan bukti dulu (I/O di luar transaksi), hapus lagi jika transaksi gagal.
        $proofPath = $proof->store('private/payments', 'local');

        try {
            $order = DB::transaction(function () use ($user, $type, $paymentKind, $method, $lines, $start, $end, $proofPath, $promoCode) {
                $priced = $type === CartService::RENTAL
                    ? $this->priceRentalLines($lines, $start, $end)
                    : $this->priceSaleLines($lines);

                $subtotal = array_sum(array_map(fn ($l) => $l['unit_price'] * $l['qty'] * $l['days'], $priced));

                $promo = $promoCode
                    ? PromoCode::usable()->where('code', $promoCode)->lockForUpdate()->first()
                    : null;
                $discount = $promo?->discountFor($subtotal) ?? 0;
                if ($discount === 0) {
                    $promo = null;
                }

                $total = max(0, $subtotal - $discount);
                $dpAmount = ($type === CartService::RENTAL && $paymentKind === 'dp') ? round($total / 2) : 0;

                $order = Order::create([
                    'type' => $type,
                    'source' => 'online',
                    'user_id' => $user->id,
                    'start_date' => $start,
                    'end_date' => $end,
                    'status' => OrderStatus::MenungguVerifikasi->value,
                    'subtotal' => $subtotal,
                    'promo_code_id' => $promo?->id,
                    'discount_amount' => $discount,
                    'dp_amount' => $dpAmount,
                    'total' => $total,
                    'terms_accepted_at' => now(),
                    'expires_at' => now()->addHours(max(1, (int) Setting::get('expire_hours', 6))),
                ]);

                foreach ($priced as $line) {
                    $order->orderItems()->create([
                        'item_id' => $line['item_id'],
                        'bundle_id' => $line['bundle_id'],
                        'item_name' => $line['name'],
                        'qty' => $line['qty'],
                        'unit_price' => $line['unit_price'],
                    ]);
                }

                // Stok barang jual langsung dikunci; dikembalikan jika order ditolak/kedaluwarsa/dibatalkan.
                if ($type === CartService::SALE) {
                    foreach ($priced as $line) {
                        Item::whereKey($line['item_id'])->decrement('stock_total', $line['qty']);
                    }
                }

                $promo?->increment('used_count');

                $order->payments()->create([
                    'kind' => $paymentKind,
                    'method' => $method,
                    'amount' => $dpAmount > 0 ? $dpAmount : $total,
                    'proof_path' => $proofPath,
                    'status' => PaymentStatus::MenungguVerifikasi->value,
                ]);

                return $order;
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete($proofPath);
            throw $e;
        }

        if ($promoCode) {
            $this->cart->removePromo();
        }
        $this->cart->clear($type);
        Log::info('checkout.placed', [
            'order_no' => $order->order_no, 'type' => $type, 'total' => $order->total,
            'payment_kind' => $paymentKind, 'method' => $method,
        ]);

        return $order->load('payments');
    }

    /**
     * URL WhatsApp admin berisi ringkasan pesanan (PRD §4.1 langkah 7).
     * Memakai format bawaan WhatsApp: *tebal*, _miring_. Tanpa perataan spasi karena font WA proporsional.
     */
    public function whatsappUrl(Order $order): string
    {
        $order->loadMissing(['user', 'orderItems', 'payments', 'promoCode']);
        $payment = $order->payments->first();
        $isRental = $order->type === CartService::RENTAL;

        $lines = [
            '*PESANAN BARU: '.$order->order_no.'*',
            'Halo Admin, saya sudah memesan lewat website.',
            '',
            'Nama: '.$order->user->name,
        ];

        if ($isRental) {
            $days = RentalPeriod::daysBetween($order->start_date->toDateString(), $order->end_date->toDateString());
            $lines[] = 'Jenis: Sewa';
            $lines[] = 'Tanggal: '.$this->tanggal($order->start_date).' – '.$this->tanggal($order->end_date)." ({$days} hari)";
        } else {
            $lines[] = 'Jenis: Pembelian';
        }

        $lines[] = '';
        $lines[] = '*Barang*';
        foreach ($order->orderItems as $item) {
            $lines[] = "• {$item->item_name} × {$item->qty}";
        }

        $lines[] = '';
        $lines[] = 'Subtotal: '.$this->rupiah($order->subtotal);
        if ((float) $order->discount_amount > 0) {
            $code = $order->promoCode?->code;
            $lines[] = 'Diskon: -'.$this->rupiah($order->discount_amount).($code ? " ({$code})" : '');
        }
        $lines[] = 'Total: '.$this->rupiah($order->total);

        $kind = $payment->kind === 'dp' ? 'DP 50%' : 'Lunas';
        $lines[] = '*Dibayar: '.$this->rupiah($payment->amount)." ({$kind}, ".strtoupper($payment->method).')*';
        if ($payment->kind === 'dp') {
            $lines[] = 'Sisa saat pengambilan: '.$this->rupiah((float) $order->total - (float) $payment->amount);
        }

        $lines[] = '';
        $lines[] = 'Bukti bayar sudah saya unggah. Mohon diverifikasi, terima kasih!';
        $lines[] = '_Detail pesanan: '.route('pesanan.detail', $order->order_no).'_';

        $number = preg_replace('/\D+/', '', (string) Setting::get('whatsapp_number', '6281234567890'));

        return "https://wa.me/{$number}?text=".rawurlencode(implode("\n", $lines));
    }

    private function rupiah(float|string|null $amount): string
    {
        return 'Rp'.number_format((float) $amount, 0, ',', '.');
    }

    private function tanggal(DateTimeInterface $date): string
    {
        return Carbon::instance($date)->locale('id')->isoFormat('D MMM YYYY');
    }

    // ------------------------------------------------------------------

    /** @return array{0:string,1:string} */
    private function singlePeriod(array $lines): array
    {
        $periods = collect($lines)->map(fn ($l) => ($l['start_date'] ?? '').'|'.($l['end_date'] ?? ''))->unique();
        if ($periods->count() !== 1) {
            throw new CartException('Semua item sewa dalam satu pesanan harus memiliki tanggal sewa yang sama.');
        }

        [$start, $end] = explode('|', $periods->first());
        if ($start < now()->toDateString() || $end <= $start) {
            throw new CartException('Tanggal sewa di keranjang sudah lewat. Silakan pilih ulang tanggal sewa.');
        }

        return [$start, $end];
    }

    /** Harga & stok sewa dari DB. Kebutuhan item dihitung gabungan (langsung + komponen paket). */
    private function priceRentalLines(array $lines, string $start, string $end): array
    {
        $bundles = Bundle::with('bundleItems')
            ->whereIn('id', array_filter(array_column($lines, 'bundle_id')))
            ->where('is_active', true)
            ->get()->keyBy('id');

        $demand = [];
        foreach ($lines as $line) {
            if ($line['bundle_id']) {
                $bundle = $bundles->get($line['bundle_id']) ?? throw new CartException("Paket {$line['name']} sudah tidak tersedia.");
                foreach ($bundle->bundleItems as $bi) {
                    $demand[$bi->item_id] = ($demand[$bi->item_id] ?? 0) + $line['qty'] * $bi->qty;
                }
            } else {
                $demand[$line['item_id']] = ($demand[$line['item_id']] ?? 0) + $line['qty'];
            }
        }

        $items = Item::whereIn('id', array_keys($demand))->lockForUpdate()->get()->keyBy('id');
        $available = $this->stock->availableForItems($items, $start, $end);

        foreach ($demand as $itemId => $qty) {
            $item = $items->get($itemId);
            if (! $item || ! $item->is_active || $item->type !== 'rental') {
                throw new CartException('Salah satu alat di keranjang sudah tidak tersedia.');
            }
            if (($available[$itemId] ?? 0) < $qty) {
                throw new CartException("Maaf, stok {$item->name} baru saja terbooking pelanggan lain (tersedia: {$available[$itemId]}).");
            }
        }

        $days = RentalPeriod::daysBetween($start, $end);

        return array_map(function ($line) use ($items, $bundles, $days) {
            $product = $line['bundle_id'] ? $bundles->get($line['bundle_id']) : $items->get($line['item_id']);

            return [
                'item_id' => $line['bundle_id'] ? null : $product->id,
                'bundle_id' => $line['bundle_id'] ? $product->id : null,
                'name' => $product->name,
                'qty' => (int) $line['qty'],
                'unit_price' => (float) $product->price,
                'days' => $days,
            ];
        }, $lines);
    }

    private function priceSaleLines(array $lines): array
    {
        $items = Item::whereIn('id', array_column($lines, 'item_id'))->lockForUpdate()->get()->keyBy('id');

        return array_map(function ($line) use ($items) {
            $item = $items->get($line['item_id']);
            if (! $item || ! $item->is_active || $item->type !== 'sale') {
                throw new CartException("Barang {$line['name']} sudah tidak tersedia.");
            }
            if ($item->stock_total < $line['qty']) {
                throw new CartException("Maaf, stok {$item->name} tidak mencukupi (sisa: {$item->stock_total}).");
            }

            return [
                'item_id' => $item->id,
                'bundle_id' => null,
                'name' => $item->name,
                'qty' => (int) $line['qty'],
                'unit_price' => (float) $item->price,
                'days' => 1,
            ];
        }, $lines);
    }
}
