<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $fillable = [
        'user_id',
        'rental_items',
        'sale_items',
        'applied_promo',
    ];

    protected $casts = [
        'rental_items' => 'array',
        'sale_items' => 'array',
        'applied_promo' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
