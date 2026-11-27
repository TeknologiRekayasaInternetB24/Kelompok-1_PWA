<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IdentityDocument extends Model
{
    protected $fillable = [
        'order_id',
        'file_path',
        'status',
        'verified_by',
        'uploaded_at',
        'verified_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'belum_diunggah' => 'Belum Diunggah',
            'menunggu_cek' => 'Menunggu Cek',
            'terverifikasi' => 'Terverifikasi',
            'ditolak' => 'Ditolak',
            'ditahan' => 'Ditahan (Barang Hilang)',
            default => ucfirst($this->status),
        };
    }
}
