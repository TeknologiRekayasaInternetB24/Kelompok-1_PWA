<?php

namespace App\Models;

use App\Services\StockService;
use App\Support\RentalPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Bundle extends Model
{
    use SoftDeletes;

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

    /** Stok paket tersedia berdasarkan komponen (lihat StockService). */
    public function availableStockForDates(?string $startDate, ?string $endDate): int
    {
        $period = RentalPeriod::fromInput($startDate, $endDate);

        return app(StockService::class)->availableForBundle($this, $period->start, $period->end);
    }
}
