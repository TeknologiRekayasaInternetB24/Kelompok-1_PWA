<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Barang, paket, kategori, dan banner (didaftarkan di AppServiceProvider).
 * Staf mengelola isinya; menghapus hanya owner (izin "hapus inventaris"), admin mengajukan dulu.
 */
class InventoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('kelola inventaris');
    }

    public function view(User $user, Model $model): bool
    {
        return $user->can('kelola inventaris');
    }

    public function create(User $user): bool
    {
        return $user->can('kelola inventaris');
    }

    public function update(User $user, Model $model): bool
    {
        return $user->can('kelola inventaris');
    }

    /** Staf tanpa izin hapus hanya bisa mengajukan, dan tidak dua kali. */
    public function requestDelete(User $user, Model $model): bool
    {
        return $user->can('kelola inventaris') && ! $user->can('hapus inventaris')
            && $model->delete_requested_at === null && $this->deletable($model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $user->can('hapus inventaris') && $this->deletable($model);
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('hapus inventaris');
    }

    /** Menghapus kategori ikut menghapus permanen barangnya (FK cascade), jadi hanya kategori kosong. */
    private function deletable(Model $model): bool
    {
        return ! $model instanceof Category || ! $model->items()->withTrashed()->exists();
    }
}
