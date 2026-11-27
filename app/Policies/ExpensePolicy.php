<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

/**
 * Pengeluaran toko (PRD FR-19). Admin merangkap kasir, jadi boleh melihat & mencatat pengeluaran.
 * Admin hanya boleh mengoreksi catatannya sendiri; menghapus hanya owner (jejak keuangan tidak hilang).
 */
class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'admin']);
    }

    public function view(User $user, Expense $expense): bool
    {
        return $user->hasAnyRole(['owner', 'admin']);
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['owner', 'admin']);
    }

    public function update(User $user, Expense $expense): bool
    {
        return $user->hasRole('owner')
            || ($user->hasRole('admin') && (int) $expense->created_by === $user->id);
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $user->hasRole('owner');
    }

    public function deleteAny(User $user): bool
    {
        return $user->hasRole('owner');
    }
}
