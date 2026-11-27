# Pengguna & hak akses

Menu: **Pengguna & Otoritas → Pelanggan & Staf**. **Khusus owner.**

## Mengelola akun

| Isian | Keterangan |
|---|---|
| Nama, nomor HP, alamat | Data pelanggan atau staf |
| Email | Boleh kosong untuk pelanggan walk-in yang tidak login ke website |
| Peran | `owner`, `admin`, atau `pelanggan` |
| Password | Wajib saat membuat akun. Saat mengedit, **kosongkan** kalau tidak ingin mengganti. |
| Status akun aktif | Matikan untuk memblokir akun. Akun yang sedang login langsung keluar pada klik berikutnya. |

Owner tidak bisa menghapus akunnya sendiri, supaya panel tidak terkunci tanpa owner.

**Menambah kasir baru:** buat akun dengan peran `admin`.
**Kasir berhenti:** matikan "Status akun aktif", jangan dihapus, supaya riwayat siapa memverifikasi pesanan apa tetap tersimpan.

## Tabel hak akses

| Menu / fitur | Pelanggan | Admin | Owner |
|---|:-:|:-:|:-:|
| Website: pesan, bayar, pesanan sendiri | ✅ | ✅ | ✅ |
| Masuk panel `/admin` | ❌ | ✅ | ✅ |
| Dasbor: antrean, jadwal, pesanan terbaru | | ✅ | ✅ |
| Dasbor: keuangan, grafik, pengunjung | | ❌ | ✅ |
| Kelola Pesanan & walk-in | | ✅ | ✅ |
| Lihat KTP & bukti bayar | ❌ | ✅ | ✅ |
| Alat & Barang, Paket, Kategori | | ✅ | ✅ |
| Banner Promo | | ✅ | ✅ |
| Kode Voucher | | ❌ | ✅ |
| Pengeluaran: lihat & catat | | ✅ | ✅ |
| Pengeluaran: hapus | | ❌ | ✅ |
| Pelanggan & Staf | | ❌ | ✅ |
| Pengaturan toko & hero | | ❌ | ✅ |

## Akun awal

`php artisan db:seed` membuat:

| Email | Peran |
|---|---|
| `owner@adzracamping.com` | owner |
| `admin@adzracamping.com` | admin |
| `pelanggan@gmail.com` | pelanggan (**tidak dibuat di production**) |

Semua akun memakai password dari `SEED_DEFAULT_PASSWORD` di `.env`, minimal 12 karakter. Seeder berhenti dengan pesan error kalau nilai itu kosong atau terlalu pendek. **Ganti password ini setelah login pertama.**

## Letak kode

| Bagian | File |
|---|---|
| Panel | `app/Filament/Resources/UserResource.php` |
| Aturan akses | `app/Policies/UserPolicy.php`, `OrderPolicy.php`, `ExpensePolicy.php`; `canAccessPanel` di `app/Models/User.php` |
| Peran (Spatie Permission) | `database/seeders/DatabaseSeeder.php` |
| Test | `tests/Feature/RbacAccessTest.php` |
