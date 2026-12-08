<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\HasDeleteRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Bundle extends Model
{
    use HasDeleteRequest, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'price',
        'image_url',
        'description',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Bundle $bundle) {
            if (empty($bundle->slug)) {
                $bundle->slug = Str::slug($bundle->name).'-'.Str::random(4);
            }
        });
    }

    public function items()
    {
        return $this->belongsToMany(Item::class, 'bundle_items')
            ->withPivot('qty');
    }

    public function bundleItems()
    {
        return $this->hasMany(BundleItem::class);
    }

    /** Masih dipakai pesanan yang mengunci stok: isi paket tidak boleh diubah (stok & pengembalian dihitung dari isi sekarang). */
    public function hasActiveOrders(): bool
    {
        return OrderItem::where('bundle_id', $this->id)
            ->whereHas('order', fn ($q) => $q->whereIn('status', OrderStatus::reservingStock()))
            ->exists();
    }
}
