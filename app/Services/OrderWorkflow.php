<?php

namespace App\Services;

use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderFlowException;
use App\Models\Item;
use App\Models\Order;
use App\Models\RentalReturn;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Seluruh perubahan status pesanan oleh admin/sistem (PRD §4.3–4.5, §5).
 * Setiap method: cek transisi valid → jalankan dalam transaksi → efek samping (stok, KTP, pembayaran).
 */
class OrderWorkflow
{
    public function __construct(private KtpStorage $ktp) {}

    // ---------------------------------------------------------------- §4.3 verifikasi pembayaran

    public function approvePayment(Order $order, User $admin): void
    {
        $next = $order->type === 'rental' ? OrderStatus::Dibooking : OrderStatus::Dibayar;

        DB::transaction(function () use ($order, $admin, $next) {
            $this->transition($order, $next);

            foreach ($order->payments()->where('status', PaymentStatus::MenungguVerifikasi->value)->get() as $payment) {
                $payment->update([
                    'status' => $payment->kind === 'dp' ? PaymentStatus::Dp->value : PaymentStatus::Lunas->value,
                    'verified_by' => $admin->id,
                    'verified_at' => now(),
                ]);
            }
        });
    }

    public function rejectPayment(Order $order, User $admin, ?string $note): void
    {
        DB::transaction(function () use ($order, $admin, $note) {
            $this->transition($order, OrderStatus::Ditolak, $note ?: 'Bukti pembayaran tidak valid.');

            $order->payments()->where('status', PaymentStatus::MenungguVerifikasi->value)->update([
                'status' => PaymentStatus::Ditolak->value,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);
        });
    }

    /** Pelunasan sisa DP di toko (PRD §14 no.4: DP wajib lunas sebelum barang keluar). */
    public function recordSettlement(Order $order, User $admin, string $method): void
    {
        $this->assertStatus($order, [OrderStatus::Dibooking, OrderStatus::SedangDisewa]);

        $remaining = $order->remaining_payment;
        if ($remaining <= 0) {
            throw new OrderFlowException('Pesanan ini sudah lunas.');
        }

        $order->payments()->create([
            'kind' => 'pelunasan',
            'method' => $method,
            'amount' => $remaining,
            'status' => PaymentStatus::Lunas->value,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);
    }

    // ---------------------------------------------------------------- §4.4 pengambilan

    public function verifyKtp(Order $order, User $admin): void
    {
        $doc = $order->identityDocument ?? throw new OrderFlowException('Pelanggan belum mengunggah KTP.');

        $doc->update([
            'status' => KtpStatus::Terverifikasi->value,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);
    }

    public function rejectKtp(Order $order, User $admin): void
    {
        $doc = $order->identityDocument ?? throw new OrderFlowException('Pelanggan belum mengunggah KTP.');

        $doc->update([
            'status' => KtpStatus::Ditolak->value,
            'verified_by' => $admin->id,
            'verified_at' => now(),
        ]);
    }

    /** Serah terima sewa: wajib Dibooking, KTP terverifikasi, dan sudah lunas. */
    public function handover(Order $order): void
    {
        $this->assertStatus($order, [OrderStatus::Dibooking]);

        if ($order->identityDocument?->status !== KtpStatus::Terverifikasi->value) {
            throw new OrderFlowException('KTP pelanggan belum diverifikasi.');
        }

        if ($order->remaining_payment > 0) {
            throw new OrderFlowException('Masih ada sisa pembayaran Rp '.number_format($order->remaining_payment, 0, ',', '.').'. Catat pelunasan terlebih dahulu.');
        }

        $this->transition($order, OrderStatus::SedangDisewa);
    }

    /** Barang jual sudah diambil pelanggan. */
    public function completeSale(Order $order): void
    {
        $this->transition($order, OrderStatus::Selesai);
    }

    // ---------------------------------------------------------------- §4.5 pengembalian

    /** Denda overtime otomatis = tarif sewa per hari × hari kalender terlambat. */
    public function lateFineFor(Order $order, string $returnedDate): array
    {
        $lateDays = max(0, (int) CarbonImmutable::parse($order->end_date)->diffInDays(CarbonImmutable::parse($returnedDate), false));
        $dailyRate = (float) $order->subtotal / max(1, $order->duration_days);

        return [$lateDays, round($lateDays * $dailyRate)];
    }

    /**
     * @param  array{returned_date:string, late_fine?:float|null, fine_note?:string|null, fine_payment_method:string,
     *               items: array<int, array{item_id:int, qty:int, condition:string, fine_amount?:float|null, note?:string|null}>}  $data
     */
    public function processReturn(Order $order, User $admin, array $data): RentalReturn
    {
        $this->assertStatus($order, [OrderStatus::SedangDisewa]);

        return DB::transaction(function () use ($order, $admin, $data) {
            [$lateDays, $autoFine] = $this->lateFineFor($order, $data['returned_date']);
            $lateFine = isset($data['late_fine']) && $data['late_fine'] !== '' ? (float) $data['late_fine'] : $autoFine;

            $return = RentalReturn::create([
                'order_id' => $order->id,
                'returned_date' => $data['returned_date'],
                'late_days' => $lateDays,
                'late_fine' => $lateFine,
                'fine_note' => $data['fine_note'] ?? null,
                'handled_by' => $admin->id,
            ]);

            $damageFine = 0;
            $hasLost = false;

            foreach ($data['items'] ?? [] as $row) {
                $qty = max(0, (int) $row['qty']);
                $fine = (float) ($row['fine_amount'] ?? 0);
                $damageFine += $fine;

                $return->items()->create([
                    'item_id' => $row['item_id'],
                    'qty' => $qty,
                    'condition' => $row['condition'],
                    'fine_amount' => $fine,
                    'note' => $row['note'] ?? null,
                ]);

                // Barang hilang mengurangi stok fisik (PRD §4.5)
                if ($row['condition'] === 'hilang' && $qty > 0) {
                    $hasLost = true;
                    Item::whereKey($row['item_id'])->decrement('stock_total', $qty);
                }
            }

            $totalFine = $lateFine + $damageFine;
            if ($totalFine > 0) {
                $order->payments()->create([
                    'kind' => 'denda',
                    'method' => $data['fine_payment_method'],
                    'amount' => $totalFine,
                    'status' => PaymentStatus::Lunas->value,
                    'verified_by' => $admin->id,
                    'verified_at' => now(),
                ]);
            }

            if ($hasLost) {
                $order->identityDocument?->update(['status' => KtpStatus::Ditahan->value]);
                $this->transition($order, OrderStatus::Selesai, 'Ada barang hilang. KTP ditahan sampai kewajiban selesai.');
            } else {
                $this->transition($order, OrderStatus::Selesai);
            }

            return $return;
        });
    }

    /** Lepas KTP yang ditahan setelah kasus barang hilang diselesaikan. */
    public function releaseHeldKtp(Order $order): void
    {
        if ($order->identityDocument?->status !== KtpStatus::Ditahan->value) {
            throw new OrderFlowException('KTP tidak dalam status ditahan.');
        }

        $this->ktp->purge($order);
    }

    // ---------------------------------------------------------------- cabang

    public function cancel(Order $order, ?string $note): void
    {
        $this->transition($order, OrderStatus::Dibatalkan, $note ?: 'Dibatalkan oleh admin.');
    }

    public function expire(Order $order): void
    {
        $this->transition($order, OrderStatus::Kedaluwarsa, 'Otomatis kedaluwarsa: pembayaran tidak diverifikasi tepat waktu.');
    }

    // ---------------------------------------------------------------- inti

    /**
     * Satu-satunya pintu perubahan status. Menjalankan efek samping:
     * - order beli batal/ditolak/kedaluwarsa → stok dikembalikan
     * - order selesai/batal → KTP dihapus (kecuali ditahan)
     */
    public function transition(Order $order, OrderStatus $next, ?string $note = null): void
    {
        $current = OrderStatus::from($order->status);

        if (! $current->canTransitionTo($next, $order->type)) {
            throw new OrderFlowException("Status tidak bisa diubah dari {$current->label()} ke {$next->label()}.");
        }

        DB::transaction(function () use ($order, $next, $note) {
            $releasesStock = in_array($next, [OrderStatus::Ditolak, OrderStatus::Kedaluwarsa, OrderStatus::Dibatalkan], true);

            if ($order->type === 'sale' && $releasesStock) {
                foreach ($order->orderItems()->whereNotNull('item_id')->get() as $line) {
                    Item::withTrashed()->whereKey($line->item_id)->increment('stock_total', $line->qty);
                }
            }

            $order->update(array_filter([
                'status' => $next->value,
                'status_note' => $note,
            ], fn ($v) => $v !== null));

            if ($next->isFinal() && $order->identityDocument?->status !== KtpStatus::Ditahan->value) {
                $this->ktp->purge($order);
            }
        });
    }

    private function assertStatus(Order $order, array $allowed): void
    {
        if (! in_array(OrderStatus::from($order->status), $allowed, true)) {
            throw new OrderFlowException('Aksi ini tidak tersedia untuk pesanan berstatus '.OrderStatus::from($order->status)->label().'.');
        }
    }
}
