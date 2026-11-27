<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    protected $fillable = [
        'date',
        'visitor_hash',
        'path',
        'referrer',
        'city',
        'device',
        'utm_source',
    ];

    /** Disimpan sebagai "Y-m-d" agar query per tanggal & index unik konsisten di semua database. */
    protected function date(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? Carbon::parse($value)->startOfDay() : null,
            set: fn ($value) => Carbon::parse($value)->toDateString(),
        );
    }
}
