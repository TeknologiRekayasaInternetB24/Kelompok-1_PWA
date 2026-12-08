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
use Illuminate\Support\Facades\Log;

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

    /**
     * Pelunasan sisa DP di toko (PRD §14 no.4: DP wajib lunas sebelum barang keluar).
     * Kalau KTP sudah cocok, pesanan langsung Sedang Disewa.
     */
    public function recordSettlement(Order $order, User $admin, string $method): void
    {
        DB::transaction(function () use ($order, $admin, $method) {
            // Dibaca ulang di dalam transaksi: klik dua kali tidak mencatat pelunasan dua kali.
            $fresh = $this->lock($order);
            $this->assertStatus($fresh, [OrderStatus::Dibooking, OrderStatus::SedangDisewa]);

            $remaining = $fresh->remaining_payment;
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
            DB::afterCommit(fn () => Log::info('payment.settled', ['order_no' => $order->order_no, 'method' => $method, 'amount' => $remaining]));

            $order->unsetRelation('payments');
            $this->startRentalIfReady($order);
        });
    }

    // ---------------------------------------------------------------- §4.4 pengambilan

    /** KTP cocok. Kalau pesanan sudah lunas, pesanan langsung Sedang Disewa. */
    public function verifyKtp(Order $order, User $admin): void
    {
        $doc = $order->identityDocument ?? throw new OrderFlowException('Pelanggan belum mengunggah KTP.');

        DB::transaction(function () use ($order, $doc, $admin) {
            $doc->update([
                'status' => KtpStatus::Terverifikasi->value,
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ]);

            $this->startRentalIfReady($order);
        });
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

    /** Dibooking → Sedang Disewa begitu KTP cocok dan sudah lunas. Selain itu tidak berbuat apa-apa. */
    private function startRentalIfReady(Order $order): void
    {
        if ($order->type === 'rental'
            && $order->status === OrderStatus::Dibooking->value
            && $order->identityDocument?->status === KtpStatus::Terverifikasi->value
            && $order->remaining_payment <= 0) {
            $this->transition($order, OrderStatus::SedangDisewa);
        }
    }

    /**
     * Serah terima manual: wajib Dibooking, KTP terverifikasi, dan sudah lunas.
     * Biasanya tidak perlu dipanggil: verifyKtp() dan recordSettlement() sudah memindahkan statusnya.
     */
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

        // Salah ketik tidak boleh menghapus stok: hanya barang pesanan ini, paling banyak sejumlah yang disewa.
        $rented = $order->rentedItems();
        foreach ($data['items'] ?? [] as $row) {
            $max = $rented[$row['item_id']]['qty'] ?? 0;
            if ((int) $row['qty'] > $max) {
                throw new OrderFlowException(($rented[$row['item_id']]['name'] ?? 'Barang ini')." disewa {$max} unit, jumlah yang diisi melebihi itu.");
            }
        }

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

    /** $refunded: uang yang sudah masuk dikembalikan, jadi tidak lagi dihitung pemasukan. Tanpa itu DP dianggap hangus. */
    public function cancel(Order $order, ?string $note, bool $refunded = false): void
    {
        DB::transaction(function () use ($order, $note, $refunded) {
            $this->transition($order, OrderStatus::Dibatalkan, $note ?: 'Dibatalkan oleh admin.');

            if ($refunded) {
                $order->payments()->where('kind', '!=', 'denda')
                    ->whereIn('status', PaymentStatus::counted())
                    ->update(['status' => PaymentStatus::Dikembalikan->value]);
                $order->unsetRelation('payments');
                DB::afterCommit(fn () => Log::info('payment.refunded', ['order_no' => $order->order_no]));
            }
        });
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
        DB::transaction(function () use ($order, $next, $note) {
            // Status dibaca ulang dari database, bukan dari objek yang mungkin sudah basi
            // (mis. tugas kedaluwarsa memuat order sebelum admin menyetujuinya).
            $current = OrderStatus::from($this->lock($order)->status);

            if (! $current->canTransitionTo($next, $order->type)) {
                throw new OrderFlowException("Status tidak bisa diubah dari {$current->label()} ke {$next->label()}.");
            }

            $releasesStock = in_array($next, [OrderStatus::Ditolak, OrderStatus::Kedaluwarsa, OrderStatus::Dibatalkan], true);

            if ($order->type === 'sale' && $releasesStock) {
                foreach ($order->orderItems()->whereNotNull('item_id')->get() as $line) {
                    Item::withTrashed()->whereKey($line->item_id)->increment('stock_total', $line->qty);
                }
            }

            // Penjaga terakhir: hanya berubah bila status di database masih sama (aman juga tanpa kunci baris).
            $changed = Order::whereKey($order->id)->where('status', $current->value)->update(array_filter([
                'status' => $next->value,
                'status_note' => $note,
                'updated_at' => now(),
            ], fn ($v) => $v !== null));
            if ($changed !== 1) {
                throw new OrderFlowException('Status pesanan baru saja diubah orang lain. Muat ulang halaman.');
            }
            $order->forceFill(array_filter(['status' => $next->value, 'status_note' => $note], fn ($v) => $v !== null))->syncOriginal();
            // Ditulis setelah commit: status yang batal (rollback) tidak muncul di log
            DB::afterCommit(fn () => Log::info('order.status_changed', [
                'order_no' => $order->order_no, 'from' => $current->value, 'to' => $next->value,
            ]));

            if ($next->isFinal() && $order->identityDocument?->status !== KtpStatus::Ditahan->value) {
                $this->ktp->purge($order);
            }
        });
    }

    /** Baris order terbaru, dikunci sampai transaksi selesai (MySQL). SQLite mengunci seluruh database saat menulis. */
    private function lock(Order $order): Order
    {
        return Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
    }

    private function assertStatus(Order $order, array $allowed): void
    {
        if (! in_array(OrderStatus::from($order->status), $allowed, true)) {
            throw new OrderFlowException('Aksi ini tidak tersedia untuk pesanan berstatus '.OrderStatus::from($order->status)->label().'.');
        }
    }
}
