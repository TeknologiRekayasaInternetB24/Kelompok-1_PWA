<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReturnItem extends Model
{
    protected $fillable = [
        'return_id',
        'item_id',
        'qty',
        'condition',
        'fine_amount',
        'note',
    ];

    protected $casts = [
        'qty' => 'integer',
        'fine_amount' => 'decimal:2',
    ];

    public function rentalReturn()
    {
        return $this->belongsTo(RentalReturn::class, 'return_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
