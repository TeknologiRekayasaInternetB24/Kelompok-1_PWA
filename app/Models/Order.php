<?php

namespace App\Models;

use Illuminate\Support\Collection;
use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Support\RentalPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Order extends Model
{
    /** Asal pesanan: website (PRD §4.1–4.2) atau datang langsung ke toko (§4.4 skenario B). */
    public const SOURCES = ['online' => 'Online', 'walkin' => 'Walk-in'];

    protected $fillable = [
        'order_no',
        'transaction_no',
        'type',
        'source',
        'user_id',
        'created_by',
        'start_date',
        'end_date',
        'status',
        'status_note',
        'subtotal',
        'dp_amount',
        'promo_code_id',
        'discount_amount',
        'total',
        'terms_accepted_at',
        'expires_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'subtotal' => 'decimal:2',
        'dp_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'terms_accepted_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            if (empty($order->order_no)) {
                $prefix = $order->type === 'sale' ? 'ADZ-SL-' : 'ADZ-RT-';
                do {
                    $orderNo = $prefix.strtoupper(Str::random(8));
                } while (static::where('order_no', $orderNo)->exists());
                $order->order_no = $orderNo;
            }
        });
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function rentalReturn()
    {
        return $this->hasOne(RentalReturn::class, 'order_id');
    }

    public function identityDocument()
    {
        return $this->hasOne(IdentityDocument::class, 'order_id');
    }

    public function getDurationDaysAttribute(): int
    {
        if ($this->type !== 'rental' || ! $this->start_date || ! $this->end_date) {
            return 1;
        }

        return RentalPeriod::daysBetween($this->start_date->toDateString(), $this->end_date->toDateString());
    }

    /** Pembayaran tagihan (tanpa denda). Memakai relasi yang sudah dimuat bila ada. */
    private function billPayments(): Collection
    {
        $payments = $this->relationLoaded('payments') ? $this->payments : $this->payments()->get();

        return $payments->where('kind', '!=', 'denda');
    }

    /** Total pembayaran terverifikasi untuk order (tanpa denda). */
    public function getTotalPaidAttribute(): float
    {
        return (float) $this->billPayments()->whereIn('status', PaymentStatus::counted())->sum('amount');
    }

    public function getRemainingPaymentAttribute(): float
    {
        $paid = $this->total_paid;

        return max(0, (float) $this->total - $paid);
    }

    /** Pembayaran yang buktinya sudah dikirim tetapi belum dicek admin. */
    public function getPendingPaymentAttribute(): float
    {
        return (float) $this->billPayments()->where('status', PaymentStatus::MenungguVerifikasi->value)->sum('amount');
    }

    /** Nominal yang dibayar di muka saat checkout: DP 50% atau penuh. */
    public function getUpfrontAmountAttribute(): float
    {
        return (float) $this->dp_amount > 0 ? (float) $this->dp_amount : (float) $this->total;
    }

    /**
     * Yang masih harus dibayar di toko saat pengambilan. Pembayaran di muka yang
     * belum diverifikasi sudah ikut dikurangkan, jadi DP 50% langsung terlihat sisanya.
     */
    public function getDueAtStoreAttribute(): float
    {
        if (in_array($this->status, [OrderStatus::Ditolak->value, OrderStatus::Kedaluwarsa->value, OrderStatus::Dibatalkan->value], true)) {
            return 0;
        }

        return max(0, (float) $this->total - $this->total_paid - $this->pending_payment);
    }

    /**
     * Ringkasan pembayaran untuk pelanggan.
     *
     * @return array{key:string,label:string}
     */
    public function getPaymentStateAttribute(): array
    {
        $isDp = (float) $this->dp_amount > 0;

        return match (true) {
            in_array($this->status, [OrderStatus::Ditolak->value, OrderStatus::Kedaluwarsa->value, OrderStatus::Dibatalkan->value], true)
                => ['key' => 'batal', 'label' => 'Tidak ditagih'],
            $this->total_paid <= 0 && $this->pending_payment > 0
                => ['key' => 'menunggu', 'label' => $isDp ? 'DP 50% menunggu verifikasi' : 'Pembayaran menunggu verifikasi'],
            $this->remaining_payment > 0
                => ['key' => 'dp', 'label' => 'DP 50% diterima'],
            default => ['key' => 'lunas', 'label' => 'Lunas'],
        };
    }

    /**
     * Order dalam satu transaksi (walk-in sewa + beli), sewa lebih dulu.
     * Order biasa hanya berisi dirinya sendiri.
     *
     * @return Collection<int, Order>
     */
    public function transactionOrders(): Collection
    {
        $orders = $this->transaction_no
            ? static::where('transaction_no', $this->transaction_no)->get()
            : new \Illuminate\Database\Eloquent\Collection([$this]);

        return $orders->load(['orderItems', 'payments', 'user', 'creator', 'identityDocument'])
            ->sortBy(fn (Order $o) => $o->type === 'rental' ? 0 : 1)
            ->values()
            ->toBase();
    }

    /**
     * Barang fisik yang dibawa pelanggan (paket dipecah ke komponennya).
     *
     * @return array<int, array{item_id:int, name:?string, qty:int}> item_id => baris
     */
    public function rentedItems(): array
    {
        $this->loadMissing('orderItems.item', 'orderItems.bundle.bundleItems.item');
        $rows = [];

        foreach ($this->orderItems as $line) {
            if ($line->item_id) {
                $rows[$line->item_id] ??= ['item_id' => $line->item_id, 'name' => $line->item?->name ?? $line->item_name, 'qty' => 0];
                $rows[$line->item_id]['qty'] += $line->qty;
            }

            foreach ($line->bundle?->bundleItems ?? [] as $bi) {
                $rows[$bi->item_id] ??= ['item_id' => $bi->item_id, 'name' => $bi->item?->name, 'qty' => 0];
                $rows[$bi->item_id]['qty'] += $line->qty * $bi->qty;
            }
        }

        return $rows;
    }

    /** Sewa Dibooking menerima foto KTP selama belum diverifikasi atau ditahan (PRD §4.4). */
    public function acceptsKtpUpload(): bool
    {
        if ($this->type !== 'rental' || $this->status !== OrderStatus::Dibooking->value) {
            return false;
        }

        $status = $this->identityDocument?->status;

        return $status === null || (KtpStatus::tryFrom($status)?->replaceable() ?? false);
    }

    public function getStatusLabelAttribute(): string
    {
        return OrderStatus::tryFrom((string) $this->status)?->label() ?? ucfirst((string) $this->status);
    }
}
