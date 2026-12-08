<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Satu-satunya tempat pembagian akses. Kode lain hanya bertanya `can('izin')`,
 * tidak menulis nama peran. Ubah akses admin lewat menu Pengguna & Staf, atau di sini.
 */
return new class extends Migration
{
    private const MATRIX = [
        'akses panel' => ['owner', 'admin'],
        'kelola pesanan' => ['owner', 'admin'],
        'hapus pesanan' => ['owner'],
        'kelola inventaris' => ['owner', 'admin'],
        'hapus inventaris' => ['owner'], // barang, paket, kategori, banner: admin mengajukan, owner menyetujui
        'kelola kode promo' => ['owner'],
        'kelola pengeluaran' => ['owner', 'admin'],
        'kelola semua pengeluaran' => ['owner'], // ubah milik orang lain & hapus
        'lihat laporan' => ['owner'],
        'kelola pengguna' => ['owner'],
        'kelola pengaturan' => ['owner'],
        'belanja' => ['pelanggan'], // staf tidak belanja memakai akun staf
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::MATRIX as $permission => $roles) {
            Permission::findOrCreate($permission, 'web');
            foreach ($roles as $role) {
                Role::findOrCreate($role, 'web')->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', array_keys(self::MATRIX))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
