# Status Pengerjaan v3: Adzra Camping Equipment

> Per 6 Desember 2026. Lanjutan dari [`dokumentasiv2.md`](dokumentasiv2.md).
> Branch: `features/swipe-loader-keamanan` (belum di-commit).
>
> Tes: `php artisan test`: **117 lulus (2411 assertions)**. Laravel 12.75, Filament 5.12, Livewire 4.

---

## Ringkasan

| Area | Yang berubah di v3 |
|---|---|
| Audit OWASP | Password staf wajib kuat, email/HP staf unik, isian pengaturan, barang, paket, dan pengeluaran tidak menerima nilai aneh. |
| Log | Format JSON, `request_id` per request, data rahasia disamarkan, event penting tercatat. |
| Tes | `tests/Feature/LoggingAndPanelInputTest.php` (4 tes): isian panel, format log, penyamaran, event keamanan. |

---

## 1. Audit OWASP Top 10

Sisi pelanggan lolos: membuka/mengunggah ke pesanan orang lain ditolak (403), nama berisi `<script>` tidak berjalan,
harga dihitung ulang di server, `composer audit` dan `npm audit` bersih. Yang diperbaiki ada di isian panel:

| No | Isian | Sebelum | Sekarang |
|---|---|---|---|
| 1 | Password pengguna (panel) | Boleh "1" | Minimal 8, huruf besar & kecil, angka, simbol (sama dengan pendaftaran) |
| 2 | Email & HP pengguna (panel) | Email ganda = halaman error 500 | Pesan "sudah dipakai" |
| 3 | Batas kedaluwarsa booking | Boleh minus | Bilangan bulat 1 sampai 72 jam |
| 4 | No. WhatsApp toko | Teks bebas | Angka dengan kode negara, 9 sampai 15 digit |
| 5 | Allowlist domain foto | Tidak dipakai kode mana pun | Dihapus |
| - | Harga barang & paket | Boleh minus | 0 sampai 100 juta |
| - | Stok barang | Boleh minus/pecahan | Bilangan bulat 0 sampai 10.000 |
| - | URL foto barang, paket, QRIS | `http://` lolos | Wajib `https://` |
| - | Isi paket | Alat yang sama bisa dipilih dua kali, jumlah pecahan | Tiap alat sekali, jumlah bulat 1 sampai 50 |
| - | Pengeluaran | Tanggal masa depan, keterangan tanpa batas | Paling lambat hari ini, keterangan maks. 1.000 huruf |

## 2. Standar log

Mengikuti [logging-management-demo](https://github.com/ProgrammerZamanNow/logging-management-demo):
log berupa data (JSON), level diatur lewat `LOG_LEVEL`, data rahasia disamarkan, dan satu request bisa dilacak lewat `request_id`.

Contoh satu baris di `storage/logs/laravel.log`:

```json
{"message":"auth.login_failed","context":{"email":"a@b.test"},"level_name":"WARNING","datetime":"2026-12-06T12:32:35+07:00","extra":{"request_id":"9b1c…","ip":"10.0.0.5"}}
```

- **Format:** `app/Logging/StructuredLog.php`, dipasang lewat `tap` di channel `single`, `daily`, `stderr`, `stdout`.
- **request_id:** `AssignRequestId` (semua request, termasuk panel). Juga dikirim di header `X-Request-Id`, jadi keluhan pelanggan bisa dicocokkan dengan log.
- **user_id:** otomatis ditambahkan begitu pengguna dikenali (event `Authenticated`).
- **Disamarkan:** password, token, secret, authorization, cookie, card, ktp, signature → `[REDACTED]`, sedalam apa pun letaknya.
- **Tidak dicatat:** isi rekening, nilai pengaturan, keterangan pengeluaran, dan query string URL (bisa berisi tanda tangan tautan).

| Event | Level | Kapan |
|---|---|---|
| `auth.login` / `auth.logout` | info | Masuk dan keluar (situs dan panel) |
| `auth.login_failed` | warning | Email/password salah |
| `auth.registered` | info | Pelanggan baru mendaftar |
| `access.denied` / `access.rate_limited` | warning | Ditolak 403 / kena batas 429 |
| `checkout.placed` | info | Pesanan online dibuat |
| `order.status_changed` | info | Setiap perubahan status (dicatat setelah tersimpan) |
| `payment.settled` / `payment.refunded` | info | Pelunasan dan uang dikembalikan |
| `ktp.uploaded` / `ktp.viewed` | info | KTP diunggah / dibuka staf |
| `user.created` / `user.updated` | notice | Akun dibuat/diubah di panel, termasuk perannya |
| `settings.updated` | notice | Nama isian pengaturan yang berubah |
| `data.delete_requested` / `data.delete_rejected` / `data.deleted` | notice | Alur hapus data |
| `expense.saved` | info | Pengeluaran dicatat/diubah |

Mencari di server: `grep '"request_id":"9b1c' storage/logs/laravel.log` atau `jq 'select(.extra.user_id==12)'`.
Di server/container pakai `LOG_STACK=stdout` dan `LOG_LEVEL=info`.

---

## File yang berubah

| File | Isi |
|---|---|
| `app/Logging/StructuredLog.php` | Baru. Format JSON + penyamaran data rahasia. |
| `app/Http/Middleware/AssignRequestId.php` | Baru. `request_id` dan `ip` di setiap baris log, header `X-Request-Id`. |
| `config/logging.php` | `tap` di channel `single`, `daily`, `stderr`; channel baru `stdout`. |
| `bootstrap/app.php` | Middleware `request_id` global; log `access.denied` / `access.rate_limited`. |
| `app/Providers/AppServiceProvider.php` | Event login/logout/gagal, `user_id` di log, log hapus data & pengeluaran. |
| `app/Services/OrderWorkflow.php`, `CheckoutService.php`, `KtpStorage.php` | Log status pesanan, pelunasan, dana kembali, checkout, unggah KTP. |
| `app/Filament/Resources/UserResource.php` (+ `Pages/CreateUser`, `Pages/EditUser`) | Password kuat, email/HP unik, log `user.created` / `user.updated`. |
| `app/Filament/Pages/ManageSettings.php` | Validasi WhatsApp, kedaluwarsa, QRIS https; allowlist domain dihapus; log `settings.updated`. |
| `app/Filament/Resources/ItemResource.php`, `BundleResource.php`, `ExpenseResource.php` | Batas nilai isian (tabel di bagian 1). |
| `app/Filament/DeleteApproval.php` | Log pengajuan dan penolakan hapus. |
| `app/Http/Controllers/Auth/RegisterController.php` | Log `auth.registered`. |
| `database/seeders/DatabaseSeeder.php` | Baris `image_domains` dihapus. |
| `.env.example` | Catatan `LOG_STACK` dan `LOG_LEVEL`. |

## Cara deploy perubahan v3

1. Tidak ada migrasi baru.
2. `.env` server: `LOG_LEVEL=info`. Pakai `LOG_STACK=stdout` bila log dikumpulkan dari output proses (container), atau `daily` bila tetap ke file.
3. `php artisan config:clear` (atau `config:cache`) setelah mengubah `.env`.

## Catatan

- Aturan isian baru hanya berlaku saat menyimpan. Data lama yang tidak memenuhi (mis. harga minus, pengeluaran bertanggal masa depan)
  harus dibetulkan dulu saat diedit.
- Baris lama di `storage/logs/laravel.log` masih berformat teks biasa; baris baru JSON.
- Baris `image_domains` yang sudah ada di tabel `settings` tidak dipakai lagi, aman dibiarkan.

## Belum dikerjakan

- Kirim log ke Loki/Grafana seperti repo contoh (cukup ambil dari `stdout` dengan Grafana Alloy).
- Log aksi admin di pesanan yang tidak mengubah status (mis. ubah catatan).
- Hal yang belum dikerjakan dari v2 tetap berlaku: lihat [`dokumentasiv2.md`](dokumentasiv2.md#belum-dikerjakan).
