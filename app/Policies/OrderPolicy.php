<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * PRD §9 A01: pelanggan hanya boleh mengakses order miliknya; staf dengan izin "kelola pesanan" boleh semua kecuali hapus.
 * Dipakai oleh route frontend dan otomatis oleh Filament (OrderResource).
 */
class OrderPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        // Hapus tidak ikut "boleh semua": admin tidak boleh, walau tombolnya dipanggil langsung.
        if (in_array($ability, ['delete', 'deleteAny'], true)) {
            return null;
        }

        return $user->is_active && $user->can('kelola pesanan') ? true : null;
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->is_active && $user->can('hapus pesanan');
    }

    public function deleteAny(User $user): bool
    {
        return $user->is_active && $user->can('hapus pesanan');
    }

    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }

    /** KTP diunggah pelanggan saat pengambilan barang (status Dibooking), selama belum diverifikasi/ditahan. */
    public function uploadKtp(User $user, Order $order): bool
    {
        return $user->id === $order->user_id && $order->acceptsKtpUpload();
    }
}
