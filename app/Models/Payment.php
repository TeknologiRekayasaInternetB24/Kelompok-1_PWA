<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'order_id',
        'kind',
        'method',
        'amount',
        'proof_path',
        'status',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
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

    public function getKindLabelAttribute(): string
    {
        return match ($this->kind) {
            'penuh' => 'Bayar Penuh',
            'dp' => 'DP 50%',
            'pelunasan' => 'Pelunasan',
            'denda' => 'Denda',
            default => ucfirst($this->kind),
        };
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->method) {
            'tunai' => 'Tunai',
            'transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            default => strtoupper($this->method),
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu_verifikasi' => 'Menunggu Verifikasi',
            'dp' => 'DP Terverifikasi',
            'lunas' => 'Lunas',
            'ditolak' => 'Ditolak',
            'dikembalikan' => 'Dikembalikan',
            default => ucfirst($this->status),
        };
    }
}
