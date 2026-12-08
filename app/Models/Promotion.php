<?php

namespace App\Models;

use App\Models\Concerns\HasDeleteRequest;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    use HasDeleteRequest;

    protected $fillable = [
        'title',
        'subtitle',
        'image_path',
        'badge',
        'button_text',
        'button_url',
        'order_position',
        'is_active',
    ];

    protected $casts = [
        'order_position' => 'integer',
        'is_active' => 'boolean',
    ];

    public function getImageUrlAttribute(): string
    {
        if ($this->image_path) {
            if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
                return $this->image_path;
            }
            return asset('storage/' . $this->image_path);
        }

        return 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=1200&q=80';
    }
}
