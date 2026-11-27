<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'item_id',
        'bundle_id',
        'item_name',
        'qty',
        'unit_price',
    ];

    protected $casts = [
        'qty' => 'integer',
        'unit_price' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function bundle()
    {
        return $this->belongsTo(Bundle::class);
    }

    public function getSubtotalAttribute(): float
    {
        return (float) ($this->qty * $this->unit_price);
    }
}
