# Status Pengerjaan v1 — Adzra Camping Equipment

> Per 27 November 2026. Ringkasan **apa yang sudah** dan **apa yang belum** dikerjakan.
> Detail teknis, alasan, dan contoh kode ada di [`dokumentasi.md`](dokumentasi.md); nomor bagian (§) merujuk ke dokumen itu.
>
> Test: `php artisan test` → **38 passed (180 assertions)**. Laravel 12.

---

## Ringkasan

| Area | Sudah | Belum |
|---|---|---|
| Alur pesanan (PRD §4–5) | ✅ Lengkap: sewa, beli, tolak, kedaluwarsa, batal | — |
| Keamanan backend | ✅ 11 dari 13 temuan + audit OWASP 27 Nov (1–5) | S7 (CSP), S10 (`.env` production) |
| Logika bisnis | ✅ B1–B12 selesai | Temuan audit baru A1–A7 |
| Performa backend | ✅ P1–P7, P9, P11 | P8, P10, P12 (tahap production) |
| Frontend | Dasbor admin/kasir didesain ulang (tema Filament Adzra) | F1–F9 (halaman publik) |
| Fitur PRD lain | Kode voucher, pengeluaran untuk kasir, pesan WhatsApp rapi | Audit log, 2FA, laporan/export, notifikasi WA otomatis |

---

## ✅ Sudah dikerjakan

### 1. Alur pesanan sesuai PRD (§4)
- [x] State machine `OrderStatus`. Status tidak bisa melompat, dan field status di form edit dikunci.
- [x] Satu checkout menghasilkan satu jenis pesanan (sewa **atau** beli); keranjang jenis lain tetap tersimpan.
- [x] Satu rentang tanggal per keranjang sewa.
- [x] Harga, stok (termasuk komponen paket), diskon, dan DP dihitung ulang dari DB dalam transaksi.
- [x] Pembelian wajib bayar penuh; DP 50% hanya untuk sewa.
- [x] Aksi admin:
  - Verifikasi Bayar;
  - Catat Pelunasan;
  - Cek KTP;
  - Serah Terima (wajib KTP terverifikasi **dan** lunas);
  - Barang Diambil;
  - Proses Kembali (kondisi per barang, denda telat otomatis);
  - Lepas KTP Ditahan;
  - Batalkan.
- [x] Barang hilang mengurangi stok dan KTP ditahan.
- [x] `orders:expire` dijadwalkan tiap 5 menit; stok dilepas dan KTP dihapus.
- [x] Pesanan beli yang ditolak, batal, atau kedaluwarsa mengembalikan stok.

### 2. Keamanan (§9.1)
- [x] **S1** Kode promo dari DB (menu Kode Voucher): masa berlaku, kuota, minimal belanja.
- [x] **S2** Cek pesanan: `digits:4` + `hash_equals`, captcha `random_int`, rate limit per IP + per no. order.
- [x] **S4** Harga & stok tidak dipercaya dari keranjang.
- [x] **S5** Akun nonaktif tidak bisa login; limiter per email+IP.
- [x] **S6** Policy (`OrderPolicy`, `UserPolicy`, `ExpensePolicy`), route `->can()`, middleware `role:`.
- [x] **S8** FormRequest untuk semua input; tanggal rusak tidak lagi 500.
- [x] **S9** KTP terenkripsi, file lama dihapus, re-upload dibatasi, header `private, no-store` + `sandbox`.
- [x] **S11** Password seeder dari env.
- [x] **S13** Captcha `random_int`; error checkout tampil sebagai pesan, bukan 500.
- [x] Sebagian **S3**: server tidak lagi menyisipkan input pengguna ke pesan.
- [x] Sebagian **S7**: HSTS, COOP, `X-XSS-Protection` dihapus.

### 3. Logika bisnis (§9.2)
- [x] B1–B10 dari audit awal.
- [x] B11: widget pengunjung selalu 0 karena format tanggal. Dinormalisasi lewat migrasi.
- [x] B12: bukti bayar ter-cache `public`. Sekarang `private, no-store`.

### 4. Performa backend (§9.3, §8.4)
- [x] P1 stok katalog dihitung dengan 2 query.
- [x] P2 `Setting` di-cache.
- [x] P3 accessor tanpa query ulang.
- [x] P4 eager load + `withExists`.
- [x] P5 grafik memakai `GROUP BY`.
- [x] P6 analitik ditulis di `terminate()` + `insertOrIgnore`.
- [x] P7 dan P9: ulasan Google dan kategori di-cache.
- [x] **P11 diputuskan: uang = `DECIMAL(12,2)` + cast `decimal:2`.** Aturan lengkap di §8.6.

### 5. Arsitektur (§8)
- [x] `FrontendController` (895 baris) dipecah menjadi 8 controller.
- [x] Logika bisnis di `app/Services`:
  - `CartService`
  - `CheckoutService`
  - `StockService`
  - `OrderWorkflow`
  - `KtpStorage`
- [x] Enum `OrderStatus`, `PaymentStatus`, `KtpStatus`.
- [x] Exception domain (`CartException`, `OrderFlowException`) dirender sebagai pesan ramah.
- [x] Test memakai SQLite in-memory dan tidak lagi menyentuh database dev.

### 6. Fitur tambahan
- [x] **Kode Voucher** (owner): rupiah/persen, maksimal potongan, minimal belanja, kuota, masa berlaku.
- [x] **Pesan WhatsApp setelah checkout** lebih rapi: no. order, barang, tanggal & lama sewa, kode promo, nominal dibayar, sisa DP (§8.5).
- [x] **Pengeluaran untuk admin/kasir** (PRD FR-19):
  - admin bisa melihat, mencatat, dan mengoreksi catatannya sendiri;
  - hanya owner yang boleh menghapus;
  - test di `RbacAccessTest`.
- [x] Perbaikan yang ketemu saat audit: kolom "Diinput Oleh" di pengeluaran sebelumnya tidak pernah terisi, dan nominal bisa negatif. Keduanya sudah diperbaiki.

### 7. Dasbor admin & kasir (tema Filament)
- [x] Tema panel sendiri: `resources/css/filament/admin/theme.css` + `tailwind.config.js` di folder yang sama, didaftarkan lewat `->viteTheme()`.
- [x] Warna hanya dari `adzra-ui-ux-brief.md`. `primary`, `success`, `info`, dan `gray` = skala hijau 143°; latar terang = cream `#F7F4EA`, latar gelap = `#0A140E`, kartu gelap = `#12261A`.
  - Mode terang: teks kecil abu memakai `#2F6B49` (kontras 6,3:1 di putih).
  - Mode gelap: tombol utama naik ke `#62A67F` dengan teks `#0A140E`, link `#93C4A8`.
  - **Pengecualian status (brief §2.5):** `warning` = amber, `danger` = merah. Hanya untuk status (perlu dicek, terlambat, ditolak, laba minus) dan selalu dengan ikon + teks.
- [x] Huruf: Plus Jakarta Sans untuk UI, Barlow Condensed untuk angka besar.
- [x] Isi dasbor (urut dari atas):
  1. **Antrean kasir** (admin + owner): Cek pembayaran, Cek KTP, Siap diambil, Harus kembali. Tiap angka membuka daftar pesanan dengan filter yang sama dengan hitungannya (filter baru `ktp_menunggu`, `siap_diambil`, `harus_kembali` di `OrderResource`). Diperbarui tiap 60 detik.
  2. **Jadwal hari ini** (admin + owner): sewa yang harus diambil atau kembali hari ini, plus yang terlambat, dengan sisa bayar.
  3. **Keuangan bulan ini** (owner): pemasukan, pengeluaran, dan laba bulan berjalan, dibandingkan dengan periode yang sama bulan lalu. Sebelumnya angka sepanjang masa.
  4. Grafik pemasukan & pesanan, grafik pengunjung, pesanan terbaru, kunjungan terbaru.
- [x] Perbaikan tampilan lama:
  - teks `&rarr;` yang tampil mentah di kartu statistik;
  - kolom kunjungan yang mengisi data palsu (`Jawa Timur`, `Desktop`) saat kosong;
  - grafik pemasukan hanya menghitung `lunas`, padahal kartu keuangan juga menghitung DP;
  - tautan "KTP menunggu" membuka semua pesanan tanpa filter;
  - badge "Beli" berwarna oranye dan pengeluaran berwarna merah sebagai dekorasi.
- [x] Status pesanan punya ikon (`OrderStatus::icon()`); Selesai/Kedaluwarsa/Dibatalkan jadi abu agar yang masih perlu tindakan lebih menonjol.
- [x] Rupiah di tabel panel: `Rp 100.000,00` (bukan `IDR 100,000.00`).
- [x] Setelah mengubah tema: `npm run build`.

### 8. Audit keamanan OWASP (27 Nov 2026)
- [x] **A07** Seeder tidak lagi punya password bawaan `password123`. Wajib isi `SEED_DEFAULT_PASSWORD` (min. 12 karakter) lewat `config('app.seed_password')`. Akun pelanggan demo tidak dibuat di production.
- [x] **A01** Middleware `LogoutInactiveUser`: akun yang dinonaktifkan langsung logout, termasuk cookie "ingat saya". Sebelumnya admin nonaktif masih bisa membuka `/internal/files/ktp/{id}`.
- [x] **A03** Rule `App\Rules\SafeLink`: link tombol promo & hero hanya `/…` atau `https://` (menolak `javascript:`, `//domain-lain`). Upload banner hanya JPG/PNG/WebP (SVG ditolak). Menutup **S12**.
- [x] **A03** Toast `app.js` mengisi pesan lewat `textContent`; tombol tutup tanpa `onclick` inline. Menutup **S3**.
- [x] **A06** Naik ke **Laravel 12** (11.x tidak dapat patch keamanan lagi). `composer audit`: 0 advisory.
- [x] Test: `SecurityHardeningTest` (admin nonaktif, SafeLink).

### 9. Dokumentasi
- [x] `dokumentasi.md`: diperbarui sesuai kode, termasuk aturan uang (§8.6), tabel frontend F1–F9 yang dirapikan (§9.4), dan hasil audit ulang (§10.1).
- [x] `dokumentasiv1.md` (file ini).
- [x] `skill-saya.md`: daftar skill Claude Code dan cara memakainya.

---

## ⏳ Belum dikerjakan

### A. Harus diperbaiki dulu (hasil audit, §10.1)
- [ ] **A1** Status pesanan bisa ditimpa oleh proses lain (cron kedaluwarsa vs admin menyetujui). Baca ulang status dengan `lockForUpdate` di `transition()`.
- [ ] **A2** Pelunasan bisa tercatat dua kali saat tombol diklik ganda. Pakai transaksi + kunci di `recordSettlement()`.
- [x] **A3** Pesanan walk-in kasir tidak membuat catatan pembayaran. Sekarang form walk-in mencatat pembayaran (penuh/DP, tunai/transfer/QRIS) saat transaksi disimpan.

### B. Sebaiknya diperbaiki (§10.1)
- [ ] **A4** Pembulatan saat membandingkan sisa bayar (aturan DECIMAL §8.6).
- [x] **A5** Cek stok walk-in dijalankan di dalam transaksi + kunci (`lockForUpdate` di `CreateOrder::handleRecordCreation`).
- [x] **A6** Test untuk walk-in `CreateOrder` (`tests/Feature/WalkinFlowTest.php`).
- [ ] **A7** Barang hilang yang sudah diarsipkan tetap mengurangi stok (`withTrashed()`).

### C. Keamanan (§10.2)
- [ ] **S7** Content-Security-Policy dengan nonce, mulai dari Report-Only (§11.2).
- [ ] **S10** `.env` production: `APP_DEBUG=false`, sesi terenkripsi, cookie secure (§13).
- [ ] Audit log pesanan & pengeluaran (`spatie/laravel-activitylog`, §11.5).
- [ ] 2FA untuk owner/admin.

### C2. Pengaturan `.env` yang memengaruhi dasbor
- [ ] `APP_TIMEZONE=UTC` → `Asia/Jakarta`. Sekarang "hari ini" di jadwal & antrean baru berganti pukul 07.00 WIB, dan jam "Diperbarui" mundur 7 jam. **Perlu keputusan:** timestamp lama tersimpan dalam UTC, jadi uji dulu di salinan database.
- [ ] `APP_LOCALE=en` → `id`, supaya tombol bawaan Filament ("Search", "Per page", "Create") ikut berbahasa Indonesia.
- [ ] Font panel dimuat dari fonts.bunny.net. Saat CSP (S7) dipasang, tambahkan domain ini atau self-host (F3).

### D. Frontend (§9.4)
- [ ] F1 Hero LCP
- [ ] F2 Thumbnail gambar
- [ ] F3 Self-host font
- [ ] F4 Livewire/Alpine di halaman publik
- [ ] F5 Hapus axios
- [ ] F6 Script inline ke `resources/js`
- [ ] F7 View Transitions
- [ ] F8 Aksesibilitas & reduced motion
- [ ] F9 Kebersihan build

### E. Fitur PRD
- [ ] Laporan bulanan (FR-22/23), termasuk pengeluaran kasir.
- [ ] Export Excel/PDF (FR-26).
- [ ] (Opsional) Notifikasi WhatsApp otomatis ke pelanggan via Cloud API resmi (§8.5).

### F. Kebersihan repo & dependensi (§10.1, §10.5)
- [ ] **A8** `composer remove simplesoftwareio/simple-qrcode` (tidak dipakai).
- [ ] **A9** Hapus `axios` + `bootstrap.js`.
- [ ] **A10** Hapus/pindahkan file scraping di root (±2,5 MB). Pindahkan `google_maps_reviews_scraped.json` ke `storage/app/`.
- [ ] **A11** Hapus `welcome.blade.php`.
- [ ] Hapus backup `database/database.backup-2026-11-27.sqlite` bila sudah tidak perlu.
- [ ] Isi `README.md`, tambahkan Larastan, jalankan Pint.
- [ ] View Composer untuk `Setting` (§11.3).

### G. Persiapan production (§13)
- [ ] P10 Redis untuk session/cache/queue; MySQL/Postgres (uji ulang `lockForUpdate`, karena SQLite mengabaikannya).
- [ ] P12 `composer install --no-dev`, `php artisan optimize`, `filament:optimize`, OPcache.
- [ ] Cron `schedule:run` + Supervisor `queue:work`.
- [ ] P8 Full-text search bila produk sudah ratusan.

---

## Urutan kerja berikutnya

1. A1–A3: uang & stok dari kasir.
2. A4–A7.
3. F6 → S7 (CSP).
4. Audit log.
5. Frontend F1–F9.
6. Laporan & export.
7. Bersihkan repo.
8. Production.

## Catatan untuk database dev
- Migrasi dan seed voucher sudah dijalankan.
- `orders:expire` sudah mengubah 13 pesanan lama menjadi kedaluwarsa.
- Backup sebelum perubahan: `database/database.backup-2026-11-27.sqlite`. Cara mengembalikan ada di §14.
- Perubahan akses pengeluaran **tidak** butuh migrasi.
