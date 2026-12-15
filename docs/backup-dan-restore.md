# Backup, Restore & Kebijakan Cache

Panduan pengamanan data (backup & restore database), pengaturan masa berlaku cache otomatis (TTL), serta pengujian otomatis di GitHub Actions.

## 1. Backup & Restore Database

File backup disimpan di `storage/app/private/backups/` (otomatis diabaikan oleh `.gitignore` sehingga tidak pernah ikut ter-push ke GitHub).

### Membuat Backup Manual

```bash
php artisan db:backup
```

Opsi tambahan:
- `--output=<path>`: simpan ke lokasi file tertentu.
- `--keep=10`: simpan 10 backup terbaru dan hapus otomatis file backup yang lebih lama (default `10`).

Untuk SQLite, perintah ini memakai `VACUUM INTO` agar hasil snapshot konsisten meskipun database sedang dipakai, lalu mencatat ukuran file dan checksum `SHA-256` di log.

### Memulihkan (Restore) Database

```bash
# Pulihkan dari file backup terbaru di storage/app/private/backups/
php artisan db:restore --force

# Atau tentukan file backup tertentu
php artisan db:restore backup-2026-12-15_14-00-00.sqlite --force
```

Aturan pengamanan sebelum menimpa database aktif:
1. Header file divalidasi (`SQLite format 3`) agar file rusak/palsu ditolak sebelum menyentuh database.
2. Sistem otomatis membuat *safety snapshot* `pre-restore-YYYY-MM-DD_HH-ii-ss.sqlite` sebelum restore dijalankan.
3. Cache aplikasi dan memo pengaturan langsung dibersihkan setelah restore selesai.

## 2. Kebijakan Cache Selektif (Auto-Expire / TTL)

Tidak semua data di-cache: transaksi pesanan, stok barang, keranjang, dan verifikasi pembayaran selalu dibaca langsung dari database. Data yang di-cache seluruhnya diberi batas waktu (TTL) agar otomatis kedaluwarsa:

| Data | Lokasi Kode | Masa Berlaku (TTL) |
|---|---|---|
| Pengaturan toko (`settings.all`) | `app/Models/Setting.php` | **30 menit** (+ auto-flush saat disimpan/dihapus) |
| Ulasan Google Maps (`google_reviews`) | `app/Http/Controllers/CatalogController.php` | **24 jam** |
| Kode OTP reset sandi (`pwd_reset_otp:*`) | `app/Http/Controllers/Auth/ForgotPasswordController.php` | **10 menit** (maks. 5 percobaan) |

## 3. Pengujian Otomatis & GitHub Actions

- **Jalankan seluruh test suite di lokal**:
  ```bash
  php artisan test
  ```
- **Jalankan khusus pengujian Backup, Restore & Cache TTL**:
  ```bash
  php artisan test --filter=BackupRestoreAndCacheTtlTest
  ```
- **GitHub Actions CI (`.github/workflows/tests.yml`)**:
  Setiap `push` atau `pull_request` ke branch `development` dan `production`, GitHub otomatis membangun aset Vite, menjalankan seluruh `php artisan test`, serta menguji langsung `php artisan db:backup` dan `php artisan db:restore --force` pada SQLite. Hasilnya bisa dilihat di tab **Actions** repository GitHub.
