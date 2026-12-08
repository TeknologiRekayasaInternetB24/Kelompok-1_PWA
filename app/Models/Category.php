<?php

namespace App\Models;

use App\Models\Concerns\HasDeleteRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Category extends Model
{
    use HasDeleteRequest;

    protected $fillable = ['name', 'slug', 'type'];

    protected static function booted(): void
    {
        static::creating(function (Category $cat) {
            if (empty($cat->slug)) {
                $cat->slug = Str::slug($cat->name) . '-' . Str::random(4);
            }
        });
    }

    public function items()
    {
        return $this->hasMany(Item::class);
    }
}
