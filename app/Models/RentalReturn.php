<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RentalReturn extends Model
{
    protected $table = 'returns';

    protected $fillable = [
        'order_id',
        'returned_date',
        'late_days',
        'late_fine',
        'fine_note',
        'handled_by',
    ];

    protected $casts = [
        'returned_date' => 'date',
        'late_days' => 'integer',
        'late_fine' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function items()
    {
        return $this->hasMany(ReturnItem::class, 'return_id');
    }

    public function handler()
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function getTotalDamageFineAttribute(): float
    {
        return (float) ($this->relationLoaded('items') ? $this->items->sum('fine_amount') : $this->items()->sum('fine_amount'));
    }

    public function getTotalAllFineAttribute(): float
    {
        return (float) ($this->late_fine + $this->total_damage_fine);
    }
}
