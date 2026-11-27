<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoCode extends Model
{
    protected $fillable = [
        'code',
        'description',
        'type',
        'value',
        'max_discount',
        'min_subtotal',
        'usage_limit',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'value' => 'integer',
        'max_discount' => 'integer',
        'min_subtotal' => 'integer',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(fn (self $promo) => $promo->code = strtoupper(trim($promo->code)));
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** Promo aktif, dalam masa berlaku, dan kuota belum habis. */
    public function scopeUsable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'));
    }

    public static function findUsable(?string $code): ?self
    {
        $code = strtoupper(trim((string) $code));

        return $code === '' ? null : static::usable()->where('code', $code)->first();
    }

    /** Potongan (rupiah, bulat) untuk subtotal tertentu. 0 jika syarat tidak terpenuhi. */
    public function discountFor(float|int $subtotal): int
    {
        $subtotal = (int) round($subtotal);
        if ($subtotal <= 0 || $subtotal < $this->min_subtotal) {
            return 0;
        }

        $discount = $this->type === 'percent'
            ? intdiv($subtotal * $this->value, 100)
            : $this->value;

        if ($this->max_discount) {
            $discount = min($discount, $this->max_discount);
        }

        return max(0, min($discount, $subtotal));
    }

    public function label(): string
    {
        if ($this->description) {
            return $this->description;
        }

        return $this->type === 'percent'
            ? "Diskon {$this->value}%"
            : 'Potongan Rp '.number_format($this->value, 0, ',', '.');
    }
}
