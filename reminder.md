# Reminder: pindah dari SQLite ke MySQL

Sekarang aplikasi memakai SQLite. Dua kejadian ini sudah dijaga, tapi caranya berbeda di tiap database:

1. **Status pesanan basi.** Contoh: tugas `orders:expire` membuat pesanan yang baru disetujui admin jadi "Kedaluwarsa".
2. **Klik dua kali** di "Catat Pelunasan" atau "Proses Kembali" sehingga uang tercatat dua kali.

## Yang sudah jalan di kedua database (tidak perlu diubah)

- `OrderWorkflow::transition()` membaca ulang status di dalam transaksi. Status hanya diubah dengan
  `UPDATE ... WHERE status = <status lama>`. Kalau 0 baris berubah, aksinya ditolak.
- `recordSettlement()` dan `processReturn()` mengecek ulang di dalam transaksi.
- `returns.order_id` sudah unik, jadi satu pesanan hanya bisa punya satu data pengembalian.

## Yang khusus SQLite (berlaku sekarang)

- `config/database.php` → `sqlite`: `busy_timeout` 5000 ms dan `journal_mode` WAL. Penulis kedua menunggu dan tidak langsung gagal.
- SQLite hanya mengizinkan satu penulis sekaligus. Akibatnya `lockForUpdate()` diabaikan, tapi transaksi yang ditulis bersamaan tetap tidak bisa sama-sama lolos.
- Migrasi `2026_12_06_000003_guard_double_settlement` membuat index unik parsial
  `payments_one_settlement` (satu `pelunasan` per pesanan). Index ini hanya dibuat di SQLite/PostgreSQL.

## Checklist saat pindah ke MySQL

1. **`.env`**: ganti `DB_CONNECTION=mysql` dan isi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
   Hapus `DB_BUSY_TIMEOUT` dan `DB_JOURNAL_MODE` bila ada, karena hanya dipakai SQLite.
2. **Engine harus InnoDB** (default MySQL 8). `lockForUpdate()` hanya mengunci baris di InnoDB.
   Tanpa InnoDB, nomor 1–2 di atas kembali terbuka.
3. **Ganti index pelunasan.** MySQL tidak punya index parsial, jadi migrasi `..._guard_double_settlement` tidak membuat apa pun di MySQL.
   Buat migrasi baru dengan kolom bantu:
   ```php
   // payments: kolom berisi order_id hanya untuk baris pelunasan, NULL untuk yang lain (NULL boleh ganda)
   DB::statement("ALTER TABLE payments ADD settlement_order_id BIGINT UNSIGNED
       AS (CASE WHEN kind = 'pelunasan' THEN order_id END) STORED");
   DB::statement('CREATE UNIQUE INDEX payments_one_settlement ON payments (settlement_order_id)');
   ```
4. **Pindahkan data** dari `database/database.sqlite`: ekspor per tabel lalu impor, atau jalankan `php artisan migrate --seed` di database kosong
   lalu salin data transaksi. Setelah itu cek jumlah baris `orders`, `payments`, `order_items`, dan `users`.
5. **Kolom `enum`** (`payments.kind`, `payments.method`) menjadi ENUM asli di MySQL. Nilai baru harus lewat migrasi.
   `payments.status` berupa string, jadi status baru `dikembalikan` tidak perlu migrasi.
6. **Zona waktu**: aplikasi memakai WIB (`Asia/Jakarta`). Pastikan koneksi MySQL tidak mengubah jam:
   biarkan `timezone` di config kosong, atau set `+07:00`.
7. **Pencarian katalog** memakai `LIKE`. Collation MySQL `utf8mb4_unicode_ci` tidak membedakan huruf besar dan kecil, sama seperti sekarang.
8. **Jalankan tes** dengan MySQL sekali (`DB_CONNECTION=mysql php artisan test` ke database uji). Terutama
   `AuditFixesTest` dan `OrderFlowTest`.
9. **Scheduler**: `orders:expire` tetap memakai `withoutOverlapping()`. Bila server lebih dari satu, tambahkan
   `->onOneServer()` dan pakai cache bersama (database/redis).
