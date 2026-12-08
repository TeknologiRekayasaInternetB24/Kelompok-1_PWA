<?php

namespace App\Policies;

use App\Models\User;

/** PRD §3: hanya owner yang mengelola akun pengguna & admin. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('kelola pengguna');
    }

    public function view(User $user, User $model): bool
    {
        return $user->can('kelola pengguna');
    }

    public function create(User $user): bool
    {
        return $user->can('kelola pengguna');
    }

    public function update(User $user, User $model): bool
    {
        return $user->can('kelola pengguna');
    }

    /** Owner tidak bisa menghapus akunnya sendiri (mencegah terkunci dari panel). */
    public function delete(User $user, User $model): bool
    {
        return $user->can('kelola pengguna') && $user->id !== $model->id;
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('kelola pengguna');
    }
}
