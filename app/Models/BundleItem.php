<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BundleItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'bundle_id',
        'item_id',
        'qty',
    ];

    public function bundle()
    {
        return $this->belongsTo(Bundle::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
