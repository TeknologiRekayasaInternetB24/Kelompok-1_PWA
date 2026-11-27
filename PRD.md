# PRD — Website Persewaan & Penjualan Alat Camping

| | |
|---|---|
| **Versi** | 0.2 (Draft) |
| **Stack** | Laravel, Filament, Tailwind CSS |
| **Status** | Draft untuk review |

**Perubahan dari v0.1:** peran disederhanakan (owner, admin, pelanggan); KTP diunggah mandiri saat pengambilan barang; aturan denda, harga, pembatalan, dan order dipastikan; foto barang berupa link eksternal; ditambah bagian keamanan OWASP Top 10.

> Tanda **[ASUMSI]** = hal yang belum dikonfirmasi dan perlu dicek (lihat bagian 14).

---

## 1. Ringkasan

Website persewaan dan penjualan alat camping dengan tampilan toko online. Pelanggan mendaftar, memilih paket bundle atau alat manual, membayar (penuh/DP 50%) secara manual via transfer atau QRIS, lalu konfirmasi ke admin lewat WhatsApp. Admin memverifikasi pembayaran, mengelola stok, mencetak nota, dan mencatat pengembalian. Owner memantau keuangan dan laporan.

## 2. Tujuan

- Mengurangi pencatatan manual dan kesalahan stok.
- Memudahkan pelanggan booking tanpa harus chat berulang.
- Mencatat seluruh transaksi (sewa, jual, denda) untuk laporan keuangan.
- Menangani data KTP secara minimal: diunggah saat pengambilan, dihapus setelah barang kembali.
- Aman terhadap kerentanan OWASP Top 10.

**Di luar cakupan (v1):** payment gateway otomatis, aplikasi mobile native, pengiriman/kurir, refund dan pembatalan booking oleh pelanggan.

## 3. Peran Pengguna (RBAC)

| Role | Dibuat oleh | Akses | Panel |
|---|---|---|---|
| **Owner** | Seeder / instalasi awal | Semua akses admin + keuangan, laporan, data pelanggan, statistik kunjungan, export, kelola akun admin, pengaturan | Filament `/admin` |
| **Admin** | Owner | Verifikasi booking, kelola stok & paket, transaksi walk-in, nota, pengembalian, denda, input pengeluaran | Filament `/admin` |
| **Pelanggan** | Registrasi mandiri | Katalog, keranjang, booking/pembelian, upload bukti bayar, upload KTP saat pengambilan, lihat status pesanan | Frontend publik |

Implementasi: `spatie/laravel-permission` + Filament Shield. Pelanggan **tidak boleh** mengakses panel Filament (dibatasi via `canAccessPanel`).

## 4. Alur Utama

### 4.1 Pelanggan — Booking Sewa Online

1. Pengunjung melihat katalog tanpa login.
2. Untuk memesan wajib **registrasi** (no. HP aktif, email, nama lengkap, password, alamat domisili) atau **login**.
3. Memilih **paket bundle** atau **alat manual**, menentukan tanggal sewa dan tanggal kembali, lalu masuk **keranjang sewa**.
4. Klik **Lanjutkan** → popup **S&K** (tombol "Setuju" aktif setelah scroll sampai bawah).
5. Halaman pembayaran:
   - Nominal: **Bayar Penuh** atau **DP 50%**.
   - Metode: **Transfer** (petunjuk + no. rekening) atau **QRIS** (popup QR statis).
   - **Upload bukti bayar** (JPG/PNG/PDF, maks. 2 MB).
6. Submit → order dibuat berstatus `Menunggu Verifikasi` dengan nomor order unik.
7. Redirect ke **WhatsApp** admin dengan pesan template otomatis (nomor order, nama, total, link status). Pelanggan tetap menekan "Kirim".
8. Pelanggan **tidak dapat mengubah atau membatalkan** booking. Perubahan hanya lewat admin.

> KTP **tidak** diminta saat booking.

### 4.2 Pelanggan — Pembelian Barang Jual Online

1. Memilih barang jual di katalog → **keranjang beli** (terpisah dari keranjang sewa).
2. Checkout → pembayaran (transfer/QRIS + upload bukti) → order beli dengan nomor order unik sendiri.
3. Admin memverifikasi → status `Dibayar` → pelanggan mengambil barang di toko → `Selesai`. **[ASUMSI]** Pembelian wajib bayar penuh, diambil di toko, tanpa pengiriman, tanpa KTP.

**Aturan order:** satu order hanya berisi **satu jenis** (sewa **atau** beli). Pelanggan yang ingin keduanya membuat dua order dengan nomor berbeda.

### 4.3 Admin — Verifikasi Booking/Pembelian

1. Admin melihat daftar order `Menunggu Verifikasi`.
2. Cross-check bukti bayar dan nominal.
3. **Setujui** → sewa: `Dibooking` (stok terbooking untuk rentang tanggal tersebut); beli: `Dibayar`. **Tolak** → `Ditolak` + alasan, stok dilepas.

### 4.4 Pelanggan Datang ke Toko

**Skenario A — Sudah booking online**
1. Pelanggan membuka halaman status pesanan atau menyebut nomor order.
2. Admin mencocokkan data di sistem (cek pelunasan jika DP).
3. Pelanggan **mengunggah mandiri foto KTP** lewat HP melalui website (halaman pengambilan), lalu admin **cross-check** KTP dengan identitas pemesan dan menandainya `Terverifikasi`.
4. Admin mengubah status ke `Sedang Disewa` → **cetak nota**.

**Skenario B — Walk-in (tanpa booking)**
1. Admin menginput data diri pelanggan (atau memilih pelanggan terdaftar), alat/paket, tanggal.
2. Pelanggan mengunggah mandiri foto KTP (alur sama seperti A), admin cross-check.
3. Admin memilih pembayaran: **Tunai / Transfer / QRIS**, penuh atau DP.
4. Status `Sedang Disewa` → cetak nota.

**Nota:** 1 lembar A4 berisi 2 bagian identik yang dapat digunting (arsip toko & arsip pelanggan). Setiap bagian memuat nomor order + QR code, daftar barang, tanggal, nominal, dan kolom tanda tangan admin (petugas) dan pelanggan.

### 4.5 Pengembalian

1. Pelanggan menyerahkan nota fisik (**tidak masuk sistem**). Admin mencari order via nomor order/QR.
2. Admin mengecek kondisi tiap item:
   - **Baik** → tanpa tagihan tambahan.
   - **Rusak** → admin menginput nominal denda secara manual + metode bayar (Tunai/Transfer/QRIS) agar tercatat sebagai pemasukan.
   - **Hilang** → KTP ditahan; admin mencatat keterangan dan nominal penggantian (jika ada); stok berkurang.
3. **Overtime:** denda = `harga sewa per hari × jumlah hari kalender terlambat`. Hari terlambat = `tanggal kembali aktual − tanggal kembali yang dijanjikan` (selisih tanggal kalender, minimal 0). Toko buka setiap hari sehingga tidak ada pengecualian hari libur. **[ASUMSI]** "Tambahan hari" diartikan sebagai biaya tambahan sebesar tarif sewa harian per hari keterlambatan; admin dapat mengoreksi manual dengan catatan (tercatat di audit log).
4. Selesai → status `Selesai`, stok kembali `Tersedia`, **file KTP dan record dihapus otomatis** (kecuali kasus `Hilang`).

### 4.6 Cek Pesanan (Publik)

Halaman `/cek-pesanan`: input nomor order + 4 digit terakhir no. HP → tampil status, item, tanggal, sisa pembayaran. Data sensitif (alamat, KTP) tidak ditampilkan. Dilindungi rate limiting.

## 5. Status

**Order sewa:** `Menunggu Verifikasi` → `Dibooking` → `Sedang Disewa` → `Selesai`. Cabang: `Ditolak`, `Kedaluwarsa` (belum bayar/diverifikasi dalam X jam).

**Order beli:** `Menunggu Verifikasi` → `Dibayar` → `Selesai`. Cabang: `Ditolak`, `Kedaluwarsa`.

**Pembayaran:** `Menunggu Verifikasi`, `DP`, `Lunas`, `Ditolak`.

**KTP:** `Belum Diunggah`, `Menunggu Cek`, `Terverifikasi`, `Ditolak`, `Dihapus`, `Ditahan`.

**Stok sewa:** `Tersedia`, `Terbooking`, `Sedang Disewa`, `Selesai Disewa`, `Habis Tersewa`. Status **dihitung per tanggal** dari order aktif yang tanggalnya beririsan, bukan diedit manual: `tersedia = stok_total − Σ qty order aktif beririsan`.

**Stok jual:** `Tersedia`, `Terjual`, `Stok Habis`.

## 6. Kebutuhan Fungsional

### 6.1 Frontend Pelanggan
- FR-01 Registrasi & login (validasi no. HP aktif, email unik).
- FR-02 Katalog sewa & jual (kategori, pencarian, tampilan toko online); foto dari link eksternal.
- FR-03 Halaman paket bundle.
- FR-04 Keranjang sewa (paket + manual, pilih tanggal) dan keranjang beli terpisah.
- FR-05 Popup S&K dengan scroll-to-bottom.
- FR-06 Pembayaran (penuh/DP 50%, transfer/QRIS, upload bukti).
- FR-07 Redirect WhatsApp dengan pesan template.
- FR-08 "Pesanan Saya" + detail status + QR/nomor order.
- FR-09 Upload mandiri foto KTP saat pengambilan barang.
- FR-10 Cek pesanan publik.

### 6.2 Panel Admin
- FR-11 Manajemen order (verifikasi, setujui, tolak).
- FR-12 CRUD alat sewa & barang jual: nama, kategori, harga, stok, **URL foto** (lihat 10).
- FR-13 CRUD paket bundle (isi item, harga paket).
- FR-14 Transaksi walk-in (sewa dan beli).
- FR-15 Cek & verifikasi KTP pelanggan.
- FR-16 Cetak nota PDF (A4, 2 bagian).
- FR-17 Proses pengembalian: kondisi per item, denda kerusakan manual, denda overtime otomatis, kehilangan.
- FR-18 Pencatatan pembayaran (tunai/transfer/QRIS) untuk semua transaksi termasuk denda.
- FR-19 Pencatatan pengeluaran operasional.

### 6.3 Panel Owner
- FR-20 Kelola akun admin (buat, nonaktifkan, reset password).
- FR-21 Dashboard keuangan: pemasukan, pengeluaran, laba.
- FR-22 Laporan barang keluar (sewa & terjual).
- FR-23 Rekap bulanan: barang terlaris, pemasukan vs pengeluaran.
- FR-24 Daftar pelanggan tersimpan.
- FR-25 Statistik kunjungan harian.
- FR-26 Export Excel & PDF.
- FR-27 Pengaturan: rekening, QRIS, no. WA, teks S&K, durasi kedaluwarsa order.

## 7. Model Data (Garis Besar)

| Tabel | Kolom utama |
|---|---|
| `users` | name, email, phone, address, password, role, is_active |
| `categories` | name, type (rental/sale) |
| `items` | category_id, name, type (rental/sale), price (per hari / jual), stock_total, image_url, description |
| `bundles` / `bundle_items` | name, price; bundle_id, item_id, qty |
| `orders` | order_no (unik), type (rental/sale), user_id, source (online/walkin), start_date, end_date, status, subtotal, dp_amount, total |
| `order_items` | order_id, item_id/bundle_id, qty, unit_price (snapshot) |
| `payments` | order_id, kind (dp/pelunasan/denda), method (tunai/transfer/qris), amount, proof_path, status, verified_by, verified_at |
| `returns` | order_id, returned_date, late_days, late_fine (snapshot tarif), handled_by |
| `return_items` | return_id, item_id, condition (baik/rusak/hilang), fine_amount, note |
| `identity_documents` | order_id, file_path (terenkripsi), status, verified_by, uploaded_at, deleted_at |
| `expenses` | date, category, amount, notes, created_by |
| `site_visits` | date, visitor_hash, path |
| `settings` | rekening, QRIS, no. WA, teks S&K, durasi kedaluwarsa |

## 8. Penanganan KTP & Data Pribadi

- KTP **diunggah mandiri oleh pelanggan saat pengambilan barang** (bukan saat booking), lalu di-cross-check admin.
- Disimpan di **disk privat** (bukan `public`), terenkripsi, diakses hanya lewat route ber-otorisasi (admin/owner) dengan **log akses**. Tidak ada URL publik.
- **Dihapus otomatis** (file + record) saat order `Selesai`. Jika `Hilang`, status `Ditahan` dan tidak dihapus sampai kasus ditutup oleh admin/owner.
- Order yang tidak pernah diambil/`Kedaluwarsa` yang sempat memiliki unggahan KTP: dihapus oleh scheduler.
- Tidak ditampilkan di laporan/export; tidak masuk log aplikasi.
- Pelanggan menyetujui pemakaian KTP lewat S&K (tujuan, masa simpan, penghapusan). Selaraskan dengan **UU PDP (UU No. 27/2022)**.

> PRD ini bukan nasihat hukum. Redaksi S&K tentang KTP sebaiknya ditinjau pihak yang kompeten.

## 9. Keamanan — OWASP Top 10

Target: aplikasi tidak memiliki temuan kritis/tinggi pada kategori OWASP Top 10. Daftar di bawah dipetakan per kategori (nama mengikuti edisi OWASP Top 10:2025; verifikasi penamaan terbaru di owasp.org).

| Kategori | Risiko di proyek ini | Kontrol |
|---|---|---|
| **A01 Broken Access Control** | Pelanggan membuka order/KTP orang lain (IDOR); pelanggan masuk panel admin; admin mengubah akun owner | Laravel **Policy** di setiap model; query selalu di-scope ke `auth()->id()`; Filament Shield + `canAccessPanel`; hanya owner yang kelola admin; ID publik berupa **nomor order acak/ULID**, bukan auto-increment; KTP/bukti bayar lewat route ber-otorisasi, bukan URL publik |
| **A02 Security Misconfiguration** | `APP_DEBUG=true` di produksi, `.env` terekspos, header tidak aman | `APP_DEBUG=false`, `.env` di luar webroot, document root ke `/public`, **security headers** (CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy), nonaktifkan Telescope/debugbar di produksi, `storage:link` tanpa folder privat |
| **A03 Software Supply Chain Failures** | Paket Composer/NPM rentan | Commit `composer.lock`/`package-lock.json`, `composer audit` + `npm audit` + Dependabot di CI, minim paket pihak ketiga, update rutin |
| **A04 Cryptographic Failures** | Password lemah, KTP terbaca, trafik tanpa TLS | HTTPS wajib, password **bcrypt/argon2** (default Laravel), file KTP terenkripsi, cookie `secure`+`httponly`+`samesite`, backup terenkripsi |
| **A05 Injection** | SQL injection, XSS (nama, alamat, catatan, URL foto), command injection | **Eloquent/query binding** (hindari `DB::raw` dengan input), output Blade `{{ }}` ter-escape, **CSP**, validasi `FormRequest`, sanitasi bila ada rich text (S&K) |
| **A06 Insecure Design** | Race condition stok (double-booking), manipulasi harga dari client, lompat status | Hitung harga, total, DP, denda **di server** (jangan percaya input client); snapshot harga; **transaksi DB + locking** (`lockForUpdate`) saat booking; state machine status (transisi valid saja); batasi unggah dan order per akun |
| **A07 Authentication Failures** | Brute force, credential stuffing, session fixation | **Rate limiting** login/registrasi/cek-pesanan, regenerasi session saat login, kebijakan password minimum, verifikasi email, **2FA** untuk owner/admin (Filament mendukung), logout menghapus session |
| **A08 Software or Data Integrity Failures** | Upload berbahaya, script eksternal tanpa verifikasi | Validasi MIME **dan** ekstensi **dan** isi file (re-encode gambar), nama file acak, simpan di disk privat; hindari CDN pihak ketiga tanpa **SRI**; deploy dari pipeline tepercaya |
| **A09 Security Logging & Alerting Failures** | Penyalahgunaan tidak terdeteksi | `spatie/laravel-activitylog` untuk perubahan status, pembayaran, denda, akses KTP; log login gagal; alert (email/WA) untuk lonjakan login gagal atau akses KTP janggal |
| **A10 Mishandling of Exceptional Conditions** | Error membocorkan detail, kegagalan di tengah transaksi (stok terpotong tapi order gagal) | Halaman error generik, `report()` ke log (bukan ke user), seluruh proses booking/pengembalian dalam **DB transaction** dengan rollback, penanganan gagal upload/queue yang eksplisit |

**Catatan tambahan**
- **CSRF:** token Laravel di semua form non-GET (Livewire menanganinya).
- **Mass assignment:** gunakan `$fillable`, jangan `$guarded = []`; `role`/`is_active` tidak boleh diisi dari input pelanggan.
- **SSRF:** server **tidak** boleh mengunduh/memproses URL foto yang diinput admin (lihat bagian 10).
- **Pengujian:** tes otorisasi (Pest) untuk setiap policy, tes IDOR, dan pemindaian berkala (OWASP ZAP / `larastan` untuk analisis statis) sebelum rilis.
- **Rate limiting** juga untuk endpoint upload dan pencarian pesanan.

## 10. Foto Barang via Link Eksternal

Foto barang **tidak diunggah ke server**; admin memasukkan **URL gambar** (mis. dari Google Drive publik, Cloudinary, Imgur, atau CDN lain) untuk menghemat storage dan beban server.

- Kolom `items.image_url` (string). Validasi: harus `https://`, panjang maks., format URL valid.
- **Allowlist domain** (di `settings`/config) agar admin tidak memasukkan sembarang domain; CSP `img-src` hanya mengizinkan domain tersebut.
- Server **tidak** melakukan fetch ke URL tersebut (mencegah SSRF). Gambar dimuat langsung oleh browser pengunjung, dengan `loading="lazy"` dan `referrerpolicy="no-referrer"`.
- Sediakan **gambar placeholder** bila link rusak (`onerror`).
- Risiko yang diterima: link bisa mati atau berubah, dan pengunjung terpapar tracking dari host gambar. Disarankan memakai layanan yang stabil (Cloudinary/ImageKit memberi transformasi ukuran lewat URL).
- Pengecualian: **bukti bayar** dan **KTP** tetap diunggah ke server (disk privat).

## 11. Kebutuhan Non-Fungsional

- **Responsif:** mobile-first.
- **Performa:** katalog < 2 detik; query ber-index (tanggal order, status); `with()` untuk mencegah N+1.
- **Audit:** perubahan status, pembayaran, stok, denda, akses KTP.
- **Backup:** database harian (`spatie/laravel-backup`), terenkripsi.
- **Lokal:** bahasa Indonesia, zona waktu `Asia/Jakarta`, format Rupiah.

## 12. Rekomendasi Library

| Kebutuhan | Library |
|---|---|
| Panel admin | `filament/filament` |
| RBAC | `spatie/laravel-permission`, `bezhansalleh/filament-shield` |
| Frontend interaktif | Livewire + Alpine.js |
| Nota & laporan PDF | `barryvdh/laravel-dompdf` (atau `spatie/laravel-pdf`) |
| Export Excel | `maatwebsite/excel` (atau export bawaan Filament) |
| Upload aman (bukti bayar, KTP) | `spatie/laravel-medialibrary` (disk privat) atau Laravel Storage |
| Audit log | `spatie/laravel-activitylog` |
| Security headers | `spatie/laravel-csp`, `bepsvpt/secure-headers` |
| Grafik dashboard | Filament Widgets (Chart.js) |
| Statistik kunjungan | tabel `site_visits` sendiri, atau Plausible/Umami |
| QR code nota | `simplesoftwareio/simple-qrcode` |
| Validasi nomor HP | `propaganistas/laravel-phone` |
| Backup | `spatie/laravel-backup` |
| Penjadwalan & antrean | Laravel Scheduler & Queue |
| Analisis statis | `larastan/larastan` |
| Testing | Pest |
| WhatsApp otomatis (fase lanjut) | Fonnte / Wablas via Laravel HTTP Client |

## 13. Fase Pengembangan

**Fase 1 — MVP:** auth & RBAC, katalog (foto link), keranjang sewa, S&K, pembayaran manual + bukti, redirect WA, verifikasi admin, stok per tanggal, cek pesanan, hardening keamanan dasar (policy, rate limit, headers).
**Fase 2:** upload & verifikasi KTP, walk-in, nota PDF, pengembalian + denda, hapus KTP otomatis.
**Fase 3:** barang jual (online & walk-in), paket bundle, pengeluaran, dashboard owner, rekap, export Excel/PDF, statistik kunjungan.
**Fase 4:** 2FA, notifikasi WA otomatis, deposit, foto kondisi barang, pentest.

## 14. Pertanyaan / Asumsi Tersisa

1. **Pembelian barang jual:** apakah wajib bayar penuh, diambil di toko, dan tanpa S&K sewa? (diasumsikan ya)
2. **Denda overtime:** dikonfirmasi = tarif sewa harian × hari kalender terlambat?
3. **Durasi kedaluwarsa** order yang belum dibayar/diverifikasi (mis. 3 jam, 6 jam, 24 jam)?
4. **DP yang tidak dilunasi** saat pengambilan: harus lunas dulu sebelum barang keluar? (disarankan ya)
5. **Refund / pembatalan:** ditunda; bagaimana jika pelanggan tidak datang (no-show)? Untuk sementara admin menandai order `Dibatalkan` manual dan kebijakan DP menyusul.
6. **Jumlah admin** dan apakah semua admin boleh melihat KTP?
7. **Kapan foto KTP dihapus** bila order sewa `Selesai` tetapi masih ada denda belum lunas?

## 15. Kriteria Sukses

- Tidak ada double-booking pada alat yang sama.
- Verifikasi pelanggan + cetak nota di toko < 3 menit.
- 100% KTP terhapus otomatis setelah order selesai (kecuali `Ditahan`).
- Tidak ada temuan kritis/tinggi pada uji keamanan OWASP.
- Laporan bulanan dapat diekspor tanpa input ulang manual.
