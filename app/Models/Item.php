<?php

namespace App\Models;

use App\Services\StockService;
use App\Support\RentalPeriod;
use App\Models\Concerns\HasDeleteRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Item extends Model
{
    use HasDeleteRequest, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'type',
        'price',
        'stock_total',
        'image_url',
        'description',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock_total' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Item $item) {
            if (empty($item->slug)) {
                $item->slug = Str::slug($item->name).'-'.Str::random(4);
            }
        });
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function bundles()
    {
        return $this->belongsToMany(Bundle::class, 'bundle_items')
            ->withPivot('qty');
    }

    /**
     * Stok tersedia pada rentang tanggal (lihat StockService).
     * Untuk daftar banyak item gunakan StockService::availableForItems() agar tidak N+1.
     */
    public function availableStockForDates(?string $startDate, ?string $endDate): int
    {
        if ($this->type === 'rental' && $startDate && $endDate) {
            $period = RentalPeriod::fromInput($startDate, $endDate);
            [$startDate, $endDate] = [$period->start, $period->end];
        }

        return app(StockService::class)->availableForItem($this, $startDate, $endDate);
    }
}
