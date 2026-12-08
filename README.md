# Adzra Camping

Website sewa dan jual alat camping. Pelanggan memesan dan membayar online, lalu mengambil alat di toko. Kasir dan owner mengelola semuanya dari panel admin.

**Teknologi:** Laravel 12, Filament 3 (panel admin), Tailwind CSS, Alpine.js, Vite, Spatie Permission. Database bawaan: SQLite.

## Dokumentasi

- **[Dokumentasi fitur](docs/README.md):** panduan setiap fitur, untuk pelanggan, kasir, owner, dan developer
- [Dokumentasi sistem](docs/dokumentasi-sistem.md): alur website, fitur, dan struktur database
- [PRD](PRD.md): kebutuhan produk
- [ERD](ERD.md): struktur database
- [Dokumentasi teknis](dokumentasi.md): arsitektur, audit, checklist production

## Instalasi

Butuh PHP 8.2+, Composer, dan Node.js 20+.

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate
```

Isi `.env`:

```dotenv
SEED_DEFAULT_PASSWORD=   # wajib, minimal 12 karakter; password akun owner & admin awal
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
```

Lalu siapkan database dan aset:

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
```

## Menjalankan

```bash
php artisan serve           # website di http://localhost:8000, panel di /admin
php artisan schedule:work   # terminal terpisah: menandai pesanan kedaluwarsa setiap 5 menit
npm run dev                 # opsional, saat mengubah CSS/JS
```

**Panel terasa lambat di lokal?** Aktifkan OPcache di `php.ini` (XAMPP: `C:\xampp\php\php.ini`), lalu jalankan ulang `php artisan serve`:

```ini
zend_extension=opcache
opcache.enable=1
opcache.enable_cli=1
```

Login panel dengan `owner@adzracamping.com` atau `admin@adzracamping.com` dan password dari `SEED_DEFAULT_PASSWORD`. Ganti password setelah login pertama.

## Test

```bash
php artisan test
```

Test memakai SQLite di memori, jadi database lokal tidak tersentuh.

## Production

Ikuti checklist di [dokumentasi.md §13](dokumentasi.md#13-deploy--checklist-production). Yang paling sering terlewat:

- `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`
- Cron `* * * * * php artisan schedule:run`; tanpa ini pesanan yang tidak dibayar terus mengunci stok
- **Jangan mengganti `APP_KEY`** setelah ada data: file KTP dienkripsi dengan kunci ini
