<?php

namespace App\Policies;

use App\Enums\KtpStatus;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

/**
 * PRD §9 A01: pelanggan hanya boleh mengakses order miliknya; owner/admin boleh semua.
 * Dipakai oleh route frontend dan otomatis oleh Filament (OrderResource).
 */
class OrderPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_active && $user->hasAnyRole(['owner', 'admin']) ? true : null;
    }

    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->user_id;
    }

    /** KTP diunggah pelanggan saat pengambilan barang (status Dibooking), selama belum diverifikasi/ditahan. */
    public function uploadKtp(User $user, Order $order): bool
    {
        if ($user->id !== $order->user_id || $order->type !== 'rental' || $order->status !== OrderStatus::Dibooking->value) {
            return false;
        }

        $status = $order->identityDocument?->status;

        return $status === null || (KtpStatus::tryFrom($status)?->replaceable() ?? false);
    }
}
