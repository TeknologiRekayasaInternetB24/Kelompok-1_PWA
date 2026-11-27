# Dokumentasi Teknis — Adzra Camping Equipment

> Diperbarui 27 November 2026, setelah perbaikan backend tahap 1, audit ulang (ponytail-audit + laravel-best-practices), dan perubahan akses pengeluaran untuk admin/kasir.
> Ringkasan apa yang **sudah** dan **belum** dikerjakan: lihat [`dokumentasiv1.md`](dokumentasiv1.md).
>
> | | Audit awal | Sekarang |
> |---|---|---|
> | `php artisan test` | 18 passed (61 assertions) | **36 passed (165 assertions)** |
> | Database test | database dev (SQLite file) | SQLite **in-memory** + seeder |
> | Controller publik | 1 file, 895 baris | 8 controller + 5 service |
>
> Status temuan: ✅ selesai · 🟡 sebagian · ⏳ belum dikerjakan

---

## Daftar Isi

1. [Ringkasan Project](#1-ringkasan-project)
2. [Teknologi](#2-teknologi)
3. [Struktur Folder](#3-struktur-folder)
4. [Alur Pesanan (sesuai PRD)](#4-alur-pesanan-sesuai-prd)
5. [Fitur yang Sudah Ada](#5-fitur-yang-sudah-ada)
6. [Model Data](#6-model-data)
7. [Daftar Route](#7-daftar-route)
8. [Arsitektur Backend](#8-arsitektur-backend)
9. [Status Temuan Audit](#9-status-temuan-audit)
10. [Temuan yang Masih Terbuka](#10-temuan-yang-masih-terbuka)
11. [Best Practice untuk Pekerjaan Berikutnya (Contoh Kode)](#11-best-practice-untuk-pekerjaan-berikutnya-contoh-kode)
12. [Testing](#12-testing)
13. [Deploy & Checklist Production](#13-deploy--checklist-production)
14. [Catatan Perubahan Database Dev](#14-catatan-perubahan-database-dev)
15. [Urutan Pengerjaan Berikutnya](#15-urutan-pengerjaan-berikutnya)

---

## 1. Ringkasan Project

Website **persewaan dan penjualan alat camping** (Adzra Camping, Malang).

- **Pelanggan:** melihat katalog, menyewa alat per tanggal, membeli barang, memesan paket (bundle), membayar via transfer/QRIS dengan mengunggah bukti bayar, lalu mengunggah KTP saat pengambilan barang.
- **Admin/Owner:** memverifikasi pembayaran dan KTP, mencatat pelunasan, serah terima, pengembalian, dan denda lewat panel **Filament** di `/admin`.

## 2. Teknologi

| Lapisan | Teknologi |
|---|---|
| Framework | Laravel 11 (PHP ^8.2) |
| Admin panel | Filament 3.2 (Livewire + Alpine.js) |
| RBAC | spatie/laravel-permission 6 (role: `owner`, `admin`, `pelanggan`); middleware alias `role` & `permission` terdaftar di `bootstrap/app.php` |
| PDF | barryvdh/laravel-dompdf 3 (nota) |
| QR | simplesoftwareio/simple-qrcode |
| Front-end | Blade + Tailwind CSS 3 + Vite 6 + Alpine (dari Livewire) |
| Database | SQLite (dev); session, cache, dan queue memakai driver `database` |
| Scheduler | `orders:expire` tiap 5 menit (`routes/console.php`) |
| Test | PHPUnit 11, 12 file feature test, SQLite `:memory:` |

## 3. Struktur Folder

```
app/
├── Console/Commands/ExpireOrders.php    # orders:expire — order lewat batas waktu → kedaluwarsa
├── Enums/                               # OrderStatus (state machine), PaymentStatus, KtpStatus
├── Exceptions/                          # CartException, OrderFlowException (dirender di bootstrap/app.php)
├── Filament/
│   ├── Pages/ManageSettings.php         # Pengaturan toko & hero (owner)
│   ├── Resources/                       # Bundle, Category, Expense, Item, Order, PromoCode, Promotion, User
│   └── Widgets/                         # 6 widget dashboard (query digabung/GROUP BY)
├── Http/
│   ├── Controllers/
│   │   ├── CatalogController.php        # beranda, katalog, detail item/paket
│   │   ├── CartController.php           # keranjang + promo
│   │   ├── CheckoutController.php       # checkout per jenis (sewa/beli)
│   │   ├── OrderController.php          # pesanan saya, detail, nota, upload KTP
│   │   ├── OrderTrackingController.php  # cek pesanan publik
│   │   ├── PrivateFileController.php    # file KTP & bukti bayar (owner/admin)
│   │   └── Auth/{Login,Register}Controller.php
│   ├── Middleware/SecurityHeaders.php, TrackSiteVisit.php
│   └── Requests/                        # AddToCart, ApplyPromo, Checkout, UploadKtp, TrackOrder, Login, Register
├── Models/                              # 17 model (baru: PromoCode)
├── Policies/                            # OrderPolicy, UserPolicy, ExpensePolicy
├── Services/                            # CartService, CheckoutService, StockService, OrderWorkflow, KtpStorage
└── Support/RentalPeriod.php             # normalisasi & hitung durasi tanggal sewa
database/migrations/                     # 10 migrasi (baru: 000050 promo_codes, 000060 index unik site_visits)
database/seeders/                        # + PromoCodeSeeder
resources/views/frontend/                # 11 halaman publik + auth
resources/js/app.js                      # tema, add-to-cart AJAX, toast, cookie consent, skeleton
tests/Feature/                           # 12 file test (baru: OrderFlowTest, AdminPanelSmokeTest)
```

Di root masih ada file sisa scraping review yang **bukan bagian aplikasi**: 9 file `*.py`, `google_thread.html` (2 MB), `rev1.html`, `Outscraper-*.xlsx`, `authentic_reviews.json`, `scraped_products.json`. `google_maps_reviews_scraped.json` **dipakai** di beranda, jadi jangan dihapus sebelum dipindahkan (lihat §10).

---

## 4. Alur Pesanan (sesuai PRD)

### 4.1 State machine

```
SEWA  : menunggu_verifikasi ──setujui──▶ dibooking ──serah terima──▶ sedang_disewa ──pengembalian──▶ selesai
BELI  : menunggu_verifikasi ──setujui──▶ dibayar   ──barang diambil──▶ selesai
CABANG: menunggu_verifikasi → ditolak | kedaluwarsa (otomatis) | dibatalkan
        dibooking / dibayar → dibatalkan (admin, mis. pelanggan tidak datang)
```

Transisi didefinisikan di `App\Enums\OrderStatus::canTransitionTo($next, $orderType)`. **Semua** perubahan status lewat `OrderWorkflow::transition()`:
- Transisi yang tidak diizinkan dilempar sebagai `OrderFlowException`, yang muncul sebagai pesan error, bukan halaman 500.
- Pesanan jual yang ditolak, kedaluwarsa, atau dibatalkan mengembalikan stoknya.
- File KTP dihapus begitu pesanan mencapai status final, kecuali status KTP-nya `ditahan`.
- Field status di form edit Filament dikunci; perubahan status hanya bisa lewat tombol aksi.

### 4.2 Langkah per tahap

| Langkah PRD | Siapa | Di mana | Aturan yang ditegakkan server |
|---|---|---|---|
| §4.1 Keranjang sewa | Pelanggan | `CartController` → `CartService::addRental` | Tanggal valid (FormRequest), stok per tanggal (termasuk komponen paket), **satu rentang tanggal per keranjang sewa** |
| §4.2 Keranjang beli | Pelanggan | `CartService::addSale` | Qty bertambah bila barang sama, tidak melebihi stok |
| §4.1/4.2 Checkout | Pelanggan | `CheckoutController` → `CheckoutService::place` | **Satu order = satu jenis** (`/checkout?type=rental\|sale`). Di dalam transaksi + `lockForUpdate`, server menghitung ulang dari DB: harga, stok, diskon, dan DP. Pembelian wajib bayar penuh. Bukti bayar dihapus jika transaksi gagal. Hanya keranjang jenis itu yang dikosongkan. |
| §4.3 Verifikasi bayar | Admin | Aksi "Verifikasi Bayar" | Setujui → `dibooking`/`dibayar`. Tolak (alasan wajib) → `ditolak`, stok jual dikembalikan. |
| §4.4 Upload KTP | Pelanggan | `OrderController@uploadKtp` | Hanya saat `dibooking` dan KTP masih bisa diganti (`OrderPolicy::uploadKtp`). File **terenkripsi** di disk privat; file lama dihapus. |
| §4.4 Cek KTP | Admin | Aksi "Cek KTP" | Cocok → `terverifikasi`. Tidak cocok → `ditolak`, pelanggan mengunggah ulang. |
| §14 no.4 Pelunasan DP | Admin | Aksi "Catat Pelunasan" | Mencatat pembayaran `pelunasan` sebesar sisa tagihan |
| §4.4 Serah terima | Admin | Aksi "Serah Terima" | Wajib `dibooking`, KTP terverifikasi, **dan lunas** |
| §4.2 Barang jual diambil | Admin | Aksi "Barang Diambil" | `dibayar` → `selesai` |
| §4.5 Pengembalian | Admin | Aksi "Proses Kembali" | Kondisi dicatat **per barang** (paket dipecah ke komponennya). Denda telat otomatis = tarif harian × hari terlambat, dan bisa dikoreksi. Denda dicatat sebagai pembayaran. **Hilang → stok berkurang dan KTP ditahan**; selain itu KTP dihapus. |
| §5 Kedaluwarsa | Sistem | `php artisan orders:expire` (tiap 5 menit) | Order `menunggu_verifikasi` yang lewat `expires_at` → `kedaluwarsa`; stok dilepas, KTP dihapus |
| FR-14 Walk-in | Admin | Buat Pesanan (Filament) | Barang dipilih dari daftar, stok dicek, total dihitung server, stok jual dikurangi |

### 4.3 Status pembayaran & KTP

| Enum | Nilai | Catatan |
|---|---|---|
| `PaymentStatus` | `menunggu_verifikasi`, `dp`, `lunas`, `ditolak` | `counted()` = `[dp, lunas]` → yang dihitung sebagai uang masuk |
| `KtpStatus` | `menunggu_cek`, `terverifikasi`, `ditolak`, `ditahan` | `replaceable()` → hanya `menunggu_cek`/`ditolak` yang boleh diunggah ulang |

---

## 5. Fitur yang Sudah Ada

### Publik / Pelanggan
- **Beranda**: hero yang bisa diatur owner, banner promo, 8 produk populer, ulasan Google Maps (di-cache 1 hari).
- **Katalog**:
  - pencarian per kata (wildcard `%`/`_` di-escape), filter tipe dan kategori (kategori di-cache);
  - pilih tanggal sewa; tanggal yang tidak valid otomatis dinormalisasi;
  - stok tersedia per tanggal dihitung dengan **2 query** untuk satu halaman.
- **Detail barang & paket**: stok paket dihitung dari komponen yang paling sedikit tersedia.
- **Keranjang**:
  - sewa dan beli dalam satu halaman, disimpan di session **dan** tabel `carts` (dipulihkan saat login);
  - harga disegarkan dari DB setiap kali keranjang dibuka.
- **Kode promo**: berasal dari tabel `promo_codes`; potongan dihitung ulang setiap kali keranjang berubah.
- **Checkout per jenis**:
  - bayar penuh / DP 50% (DP hanya untuk sewa), metode transfer/QRIS;
  - upload bukti bayar ke disk privat;
  - setelah itu pelanggan diarahkan ke WhatsApp admin dengan ringkasan pesanan yang rapi (lihat §8.5).
- **Pesanan Saya**, **Detail Pesanan** (dilindungi policy), **Upload KTP** (terenkripsi), **Nota PDF**.
- **Cek Pesanan publik**:
  - input: no. order + 4 digit HP + captcha;
  - dicek dengan `hash_equals`, dibatasi rate limit per IP **dan** per nomor order;
  - data pemesan ditampilkan dalam bentuk masking.
- **Register** (password kuat, nomor HP unik), **Login** (menolak akun nonaktif, limiter per email+IP), **Logout**.
- Dark mode, cookie consent, loading skeleton, scroll reveal.

### Admin Panel (Filament)
- **Pesanan**:
  - semua aksi workflow ada di satu menu aksi: Verifikasi Bayar, Catat Pelunasan, Cek KTP, Serah Terima, Barang Diambil, Proses Kembali, Lepas KTP Ditahan, Batalkan;
  - tombol hanya muncul bila transisinya valid;
  - tersedia nota PDF;
  - hapus pesanan hanya untuk owner, dan file KTP ikut dihapus.
- **Buat Pesanan (walk-in)**: stok dicek dan total dihitung server.
- **Kode Voucher** (baru, owner): jenis potongan (rupiah/persen), maksimal potongan, minimal belanja, kuota, masa berlaku, aktif/nonaktif.
- **Alat & Barang**, **Kategori**, **Paket Bundle**, **Banner Promo**.
- **Pengeluaran** (owner + admin, karena admin merangkap kasir):
  - admin bisa melihat, mencatat, dan mengoreksi catatannya sendiri;
  - hanya owner yang boleh menghapus;
  - kolom "Diinput Oleh" terisi otomatis;
  - nominal minimal Rp1.
- Khusus owner (dikunci policy): **Pengguna & Role**, **Pengaturan Toko**, **Kode Voucher**.
- **Dashboard**:
  - antrean operasional;
  - ringkasan keuangan (pemasukan termasuk DP, pelunasan, dan denda);
  - grafik pendapatan 7 hari, grafik pengunjung, asal pengunjung, order terbaru.

---

## 6. Model Data

```
users ─┬─< orders ─┬─< order_items >── items >── categories
       │           │                └─ bundles ─< bundle_items >── items
       │           ├─< payments            (jenis: penuh/dp/pelunasan/denda)
       │           ├── identity_documents  (1:1, KTP terenkripsi)
       │           ├── returns (1:1) ─< return_items
       │           └── promo_codes         (promo_code_id, discount_amount)
       ├── carts (1:1, JSON)
       └─< expenses (created_by)
promotions (banner), settings (key-value, di-cache), site_visits (unik per date+visitor_hash)
```

Catatan:
- Kolom `orders.status`, `payments.status`, dan `identity_documents.status` tetap bertipe string di database. Nilainya berasal dari enum di `app/Enums`, jadi saat menulis atau query gunakan `->value`.
- `Order::booted()` membuat `order_no` unik secara otomatis.
- Accessor `total_paid` dan `remaining_payment` memakai relasi yang sudah di-load, sehingga tidak menjalankan query ulang.

## 7. Daftar Route

| Method | URI | Middleware | Handler |
|---|---|---|---|
| GET | `/`, `/katalog`, `/katalog/item/{slug}`, `/paket`, `/paket/{slug}` | web | `CatalogController` |
| GET | `/cek-pesanan` | web | `OrderTrackingController@show` |
| POST | `/cek-pesanan` | `throttle:order-tracking` (10/menit per IP + 10/jam per no. order) | `OrderTrackingController@search` |
| GET/POST | `/login` | guest, `throttle:10,1` (+ limiter per email+IP) | `Auth\LoginController` |
| GET/POST | `/register` | guest, `throttle:5,1` | `Auth\RegisterController` |
| POST | `/logout` | auth | `Auth\LoginController@destroy` |
| GET/POST | `/cart`, `/cart/add`, `/cart/remove`, `/cart/clear`, `/cart/promo/{apply,remove}` | auth, throttle 10–30/menit | `CartController` |
| GET/POST | `/checkout?type=rental\|sale`, `/checkout/process` | auth, `throttle:10,1` | `CheckoutController` |
| GET | `/pesanan-saya` | auth | `OrderController@index` |
| GET | `/pesanan/{order:order_no}`, `/pesanan/{order:order_no}/nota` | auth, `can:view,order` | `OrderController` |
| POST | `/pesanan/{order:order_no}/upload-ktp` | auth, `throttle:10,1`, `UploadKtpRequest` → policy `uploadKtp` | `OrderController@uploadKtp` |
| GET | `/internal/files/ktp/{identityDocument}`, `/internal/files/proof/{payment}` | auth, `role:owner\|admin` | `PrivateFileController` |
| — | `/admin/*` | Filament (`canAccessPanel`) | panel admin |

Nama route lama (`cart.add`, `checkout.process`, `pesanan.detail`, `admin.view-ktp`, dll.) **tetap dipertahankan** sehingga view tidak perlu diubah.

---

## 8. Arsitektur Backend

### 8.1 Pembagian tanggung jawab

```
Request ─▶ FormRequest (validasi + authorize) ─▶ Controller (tipis) ─▶ Service ─▶ Model/DB
                                                         │
Filament Action ─────────────────────────────────────────┴─▶ OrderWorkflow ─▶ OrderStatus (aturan transisi)
```

| Class | Tugas |
|---|---|
| `StockService` | `allocatedForItems()` menghitung stok terpakai untuk banyak item sekaligus dengan 2 query (sewa langsung + via `bundle_items`). Tersedia juga `availableForItems/Item/Bundle()`. `Item::availableStockForDates()` dan `Bundle::availableStockForDates()` mendelegasikan ke sini. |
| `CartService` | Mengelola keranjang di session + tabel `carts`, aturan satu rentang tanggal, `refresh()` harga dari DB, promo (`applyPromo`, `syncPromo`, `discount`), dan `restoreFor()` saat login. |
| `CheckoutService` | `place()` membuat order dalam transaksi: validasi ulang stok dan harga dari DB, terapkan promo (`used_count`++), DP/penuh, kurangi stok jual, rollback file bukti bila gagal. `whatsappUrl()` membuat link `wa.me` berisi ringkasan pesanan (§8.5). |
| `OrderWorkflow` | Semua aksi admin pada pesanan (lihat §4.2) dan `transition()` sebagai satu-satunya pintu perubahan status. |
| `KtpStorage` | Menyimpan KTP terenkripsi (`Crypt::encryptString`) di `storage/app/private/ktp/{uuid}.bin`, membaca (dengan fallback untuk file lama yang belum terenkripsi), dan `purge()`. |
| `RentalPeriod` | `fromInput()` membersihkan tanggal (fallback ke besok/lusa bila tidak valid); `days()` / `daysBetween()` menghitung durasi sewa. |

### 8.2 Otorisasi

| Policy / mekanisme | Aturan |
|---|---|
| `OrderPolicy::before` | Owner/admin yang aktif boleh semua |
| `OrderPolicy::view` | Pelanggan hanya pesanan miliknya (mencegah IDOR) |
| `OrderPolicy::uploadKtp` | Pemilik pesanan, pesanan sewa berstatus `dibooking`, dan status KTP masih `replaceable()` |
| `UserPolicy` | Owner saja; owner tidak bisa menghapus dirinya sendiri |
| `ExpensePolicy` | Lihat & tambah: owner + admin (kasir, PRD FR-19). Edit: owner, atau admin untuk catatan yang ia buat sendiri. Hapus: owner saja. |
| `PromoCodeResource` | Owner saja (`canViewAny/Create/Edit/Delete`) |
| Route file privat | `role:owner\|admin`. Respons `Cache-Control: private, no-store`, CSP `sandbox`, `nosniff`. Setiap akses KTP dicatat di log. |

### 8.3 Penanganan error
- `CartException` → pesan ramah (JSON 422 untuk AJAX, atau redirect + flash).
- `OrderFlowException` → dirender global di `bootstrap/app.php` sebagai `back()->with('error')` atau JSON 422.
- Helper `Controller::respond()` menyatukan respons AJAX/non-AJAX.

### 8.4 Performa
- Katalog: stok satu halaman dihitung dengan 2 query (sebelumnya puluhan). Ulasan Google dan kategori di-cache.
- `Setting::get()`: semua setting di-cache + memo statis per request; cache otomatis dihapus saat `saved`/`deleted`.
- Tabel pesanan Filament dan widget memakai eager load + `withExists` (tidak ada query per baris).
- Grafik pendapatan & pengunjung memakai `GROUP BY` (2 query, sebelumnya 14 + 7).
- `TrackSiteVisit` menulis di `terminate()` (setelah respons terkirim) dengan `insertOrIgnore` + index unik + hash HMAC. Middleware didaftarkan sebagai singleton.

### 8.5 Pesan WhatsApp setelah checkout

Setelah checkout berhasil, `CheckoutController@store` mengarahkan pelanggan ke `CheckoutService::whatsappUrl()`. Hasilnya link `wa.me/{whatsapp_number}?text=...` ke nomor admin di Pengaturan Toko, dan pelanggan tinggal menekan **Kirim**. Cara ini tidak butuh library, gratis, tidak berisiko akun diblokir, dan sesuai PRD §4.1 langkah 7.

Contoh isi pesan:
```
*PESANAN BARU — ADZ-RT-8K2J1M4Q*
Halo Admin, saya sudah memesan lewat website.

Nama: Budi
Jenis: Sewa
Tanggal: 28 Nov 2026 – 30 Nov 2026 (2 hari)

*Barang*
• Tenda Dome Kapasitas 4 Orang × 1
• Carrier 60L × 2

Subtotal: Rp180.000
Diskon: -Rp15.000 (ADZRAHEMAT)
Total: Rp165.000
*Dibayar: Rp82.500 (DP 50%, TRANSFER)*
Sisa saat pengambilan: Rp82.500

Bukti bayar sudah saya unggah. Mohon diverifikasi, terima kasih!
_Detail pesanan: https://domain/pesanan/ADZ-RT-8K2J1M4Q_
```

Aturan template:
- Hanya memakai format bawaan WhatsApp (`*tebal*`, `_miring_`).
- Tidak meratakan kolom dengan spasi, karena font WhatsApp proporsional sehingga hasilnya berantakan di HP.
- Baris **Tanggal** hanya muncul untuk sewa. Baris **Diskon** hanya muncul bila ada potongan. Baris **Sisa** hanya muncul untuk DP.
- Semua angka diambil dari order yang tersimpan, bukan dari keranjang.
- Pesanan lama yang dibuat sebelum migrasi `000050` tidak memiliki `discount_amount`, jadi baris diskonnya tidak muncul.

**Notifikasi otomatis toko → pelanggan** (mis. "pembayaran disetujui", pengingat pengembalian) **belum ada**. Pilihan open source bila nanti dibutuhkan:

| Pilihan | Jenis | Catatan |
|---|---|---|
| `netflie/whatsapp-cloud-api` (PHP, MIT) | Klien WhatsApp Cloud API **resmi** (Meta) | **Disarankan.** Perlu verifikasi Meta Business, template pesan yang disetujui, dan biaya per pesan |
| WAHA / Evolution API / Baileys / whatsapp-web.js | Gateway self-host, **tidak resmi** | Gratis, tetapi nomor bisa diblokir WhatsApp. Jangan pakai nomor utama toko. |

Titik pasangnya sudah jelas: buat Laravel Notification channel yang berjalan lewat queue, lalu panggil dari `OrderWorkflow` (`approvePayment`, `rejectPayment`, `handover`, `processReturn`). Semua perubahan status sudah lewat satu pintu.

### 8.6 Aturan uang (DECIMAL) — best practice project ini

**Keputusan:** uang disimpan sebagai `DECIMAL(12,2)`, **bukan** integer rupiah dan **bukan** float. Semua kolom uang yang ada sudah mengikuti aturan ini: `items.price`, `bundles.price`, `orders.subtotal/dp_amount/discount_amount/total`, `order_items.unit_price`, `payments.amount`, `returns.late_fine`, `return_items.fine_amount`, `expenses.amount`.

| Lapisan | Aturan | Contoh |
|---|---|---|
| Migrasi | Selalu `decimal(12, 2)` (maks Rp9.999.999.999,99). Jangan `float`/`double`. | `$table->decimal('amount', 12, 2)->default(0);` |
| Model | Cast `'decimal:2'`. Nilainya dibaca sebagai **string** `"82500.00"`, sehingga presisi dari DB tidak hilang. | `protected $casts = ['amount' => 'decimal:2'];` |
| Validasi | `numeric`, `min:0` (atau `minValue(1)` di Filament), `decimal:0,2`. | `'amount' => ['required', 'numeric', 'min:1', 'decimal:0,2']` |
| Hitung | Bulatkan hasil ke 2 desimal **sebelum disimpan atau dibandingkan**. Untuk penjumlahan yang panjang, pakai `bcadd`/`bcsub` dengan skala 2. | `round($total - $paid, 2)` · `bcsub($total, $paid, 2)` |
| Bandingkan | Jangan `==` atau `> 0` langsung pada hasil float. Bandingkan setelah dibulatkan, atau pakai `bccomp`. | `bccomp($remaining, '0', 2) === 1` |
| Persen/DP | Hitung lalu bulatkan **sekali**. Sisa = total − DP, sehingga DP + sisa selalu sama persis dengan total. | `$dp = round($total / 2, 2); $sisa = round($total - $dp, 2);` |
| Agregat DB | `SUM(amount)` di DB sudah tepat untuk DECIMAL; bulatkan setelah diubah ke PHP. | `round((float) Payment::sum('amount'), 2)` |
| Tampilan | Rupiah tanpa sen: `number_format($v, 0, ',', '.')`; Filament: `->money('IDR')`. | `Rp82.500` |
| Uang yang bukan kolom | Nilai potongan voucher (`promo_codes.value/max_discount/min_subtotal`) masih `unsignedInteger`. Itu boleh selama nilainya rupiah bulat, tetapi untuk konsistensi sebaiknya ikut `decimal(12,2)` bila tabel itu diubah lagi. | — |

Yang **belum** sesuai aturan ini (lihat temuan A4 di §10): `Order::getRemainingPaymentAttribute()` dan `getTotalPaidAttribute()` menghitung dengan float tanpa pembulatan, lalu `handover()` membandingkannya dengan `> 0`.

---

## 9. Status Temuan Audit

### 9.1 Keamanan

| ID | Tingkat | Temuan | Status | Penyelesaian |
|---|---|---|---|---|
| S1 | 🔴 | Kode promo apa pun diterima | ✅ | Tabel `promo_codes`, `PromoCode::findUsable()` + `discountFor()`, menu Kode Voucher, `used_count` bertambah saat checkout |
| S2 | 🔴 | Bypass nomor HP di cek pesanan (`LIKE '%%%%'`) | ✅ | `digits:4` + `hash_equals`; captcha `random_int` diganti setiap percobaan; rate limit per IP + per no. order |
| S3 | 🟠 | XSS lewat toast `innerHTML` | 🟡 | Server tidak lagi menyisipkan input pengguna ke pesan; kode promo dibatasi `^[A-Z0-9_-]+$`. **`app.js` belum diubah.** |
| S4 | 🟠 | Harga & stok paket dipercaya dari keranjang | ✅ | `CheckoutService` menghitung ulang dari DB dalam transaksi |
| S5 | 🟠 | Akun nonaktif bisa login | ✅ | `Auth::attempt([... 'is_active' => true])` + limiter per email+IP |
| S6 | 🟠 | Otorisasi tersebar, tanpa Policy | ✅ | `OrderPolicy`, `UserPolicy`, `ExpensePolicy`, route `->can()`, middleware `role:` |
| S7 | 🟡 | Header keamanan kurang | 🟡 | HSTS (saat HTTPS), COOP, `X-XSS-Protection` dihapus. **CSP belum.** |
| S8 | 🟡 | Tanggal tidak valid → 500 | ✅ | FormRequest + `RentalPeriod::fromInput()` |
| S9 | 🟡 | Upload file (re-upload bebas, file yatim, cache publik) | ✅ | KTP terenkripsi, file lama dihapus, re-upload dibatasi policy, bukti dihapus saat transaksi gagal, header `no-store` + `sandbox` |
| S10 | 🟡 | `.env` dev (`APP_DEBUG=true`, sesi tidak terenkripsi) | ⏳ | Wajib diubah saat production (§13) |
| S11 | 🟡 | Password seeder lemah | ✅ | Dibaca dari env `SEED_DEFAULT_PASSWORD` (default lokal `password123`) |
| S12 | 🔵 | Allowlist domain gambar tidak dipakai, URL CTA bebas | ⏳ | Contoh di §11.4 |
| S13 | 🔵 | Captcha `rand()`, exception checkout → 500 | ✅ | `random_int`; exception domain dirender sebagai pesan |

### 9.2 Logika bisnis

| ID | Temuan | Status | Penyelesaian |
|---|---|---|---|
| B1 | Keranjang sewa bisa berisi beberapa tanggal | ✅ | Satu rentang tanggal per keranjang sewa (dicek di keranjang dan checkout) |
| B2 | Tidak ada proses kedaluwarsa | ✅ | `orders:expire` + scheduler |
| B3 | Stok jual tidak kembali saat ditolak/batal | ✅ | Dikembalikan di `OrderWorkflow::transition()` |
| B4 | Serah terima bisa sebelum verifikasi | ✅ | Wajib `dibooking` + KTP terverifikasi + lunas |
| B5 | Status order bisa diubah bebas | ✅ | State machine di enum; field status dikunci |
| B6 | Diskon persen tidak dihitung ulang | ✅ | Hanya kode yang disimpan; potongan dihitung ulang (`syncPromo`) |
| B7 | Widget pemasukan tanpa DP | ✅ | Memakai `PaymentStatus::counted()` |
| B8 | Qty barang jual tertimpa | ✅ | Qty ditambahkan |
| B9 | KTP terverifikasi/ditahan bisa diganti | ✅ | `KtpStatus::replaceable()` di policy |
| B10 | Kode mati di `applyPromo` | ✅ | Hilang bersama `FrontendController` |
| B11 | *(baru ditemukan)* `site_visits.date` tersimpan `Y-m-d 00:00:00`, widget pengunjung selalu 0 | ✅ | Dinormalisasi di migrasi `000060` + mutator di model |
| B12 | *(baru ditemukan)* Bukti bayar dikirim `Cache-Control: public` | ✅ | Konten dikirim langsung dengan header `private, no-store` |

### 9.3 Optimasi back-end

| ID | Temuan | Status |
|---|---|---|
| P1 | N+1 perhitungan stok | ✅ `StockService` (2 query) |
| P2 | `Setting::get()` 1 query per panggilan | ✅ cache + memo |
| P3 | Accessor menjalankan query | ✅ memakai relasi yang dimuat |
| P4 | Query per baris di tabel Filament | ✅ eager load + `withExists` |
| P5 | Widget grafik 7–14 query | ✅ `GROUP BY` |
| P6 | Analitik menulis DB secara sinkron | ✅ `terminate()` + `insertOrIgnore` |
| P7 | Baca JSON ulasan setiap request | ✅ di-cache 1 hari |
| P8 | Pencarian `LIKE` pada TEXT | ⏳ cukup untuk skala sekarang |
| P9 | `Category::all()` setiap katalog | ✅ di-cache |
| P10 | Session/cache/queue di SQLite | ⏳ production → Redis/MySQL |
| P11 | Tipe data uang | ✅ diputuskan **DECIMAL(12,2)** + cast `decimal:2` (aturan di §8.6). Sisa pekerjaan: pembulatan saat membandingkan (A4). |
| P12 | Optimasi deploy | ⏳ checklist §13 |

### 9.4 Front-end

Tahap frontend **belum dimulai**. Semua item di bawah berstatus ⏳.

| ID | Prioritas | Masalah | File | Perbaikan | Dampak |
|---|---|---|---|---|---|
| F1 | Tinggi | Hero tanpa `width/height`, `fetchpriority`, `srcset` (elemen LCP) | `frontend/home.blade.php` | Tambah atribut di atas (§11.6) | LCP lebih cepat, tidak ada layout shift |
| F2 | Sedang | Gambar produk ukuran penuh dari domain luar | view katalog/detail | Thumbnail 600 px WebP/AVIF + `preconnect` | Hemat kuota, halaman lebih ringan |
| F3 | Sedang | 5 ketebalan Google Fonts (render-blocking); `Inter` di config tapi tidak dimuat | `layouts/app.blade.php`, `tailwind.config.js` | Self-host 2–3 ketebalan, `font-display: swap`, perbaiki urutan font | Teks tampil lebih cepat |
| F4 | Sedang | Livewire + Alpine dimuat di semua halaman publik | `layouts/app.blade.php` | Impor `alpinejs` saja di `app.js` atau pakai `<details>`/`<dialog>` | Bundle JS lebih kecil |
| F5 | Rendah | `axios` diimpor tapi semua request pakai `fetch` | `resources/js/bootstrap.js`, `package.json` | Hapus `import './bootstrap'` + paket `axios` | −1 dependensi |
| F6 | Tinggi | Script inline + `csrf_token()` di dalam script | `frontend/cart.blade.php` | Pindah ke `resources/js`, CSRF dari `<meta>` | Syarat CSP (S7) |
| F7 | Rendah | Overlay skeleton di setiap klik link | `resources/js/app.js` | View Transitions: `@view-transition { navigation: auto; }` | Tidak ada kedipan |
| F8 | Sedang | Animasi tanpa `prefers-reduced-motion`; toast tanpa `role`/`aria-live`; tombol tutup tanpa label | view + `app.js` | `motion-safe:`, `role="status"`, `aria-label="Tutup"` (§11.1) | Aksesibilitas |
| F9 | Rendah | `require()` di project ESM; `welcome.blade.php` tidak dipakai | `tailwind.config.js`, `resources/views/welcome.blade.php` | Ganti ke `import`, hapus file | Kebersihan build |

**Urutan kerja yang disarankan:**
1. S3 (toast), lalu F6.
2. CSP Report-Only (S7).
3. F1 dan F3.
4. F4 dan F5.
5. F2, F7, F8, dan F9.

**Yang sudah diubah di view** (hanya penyesuaian agar cocok dengan backend baru):
- `katalog.blade.php` memakai `$item->available ?? $item->stock_total`.
- `detail_pesanan.blade.php`: bagian KTP tampil saat `dibooking`/`sedang_disewa`, dan form-nya dibungkus `@can('uploadKtp', $order)`.

---

## 10. Temuan yang Masih Terbuka

### 10.1 Hasil audit ulang (27 Nov 2026)

Audit dengan `/ponytail-audit` + `/laravel-best-practices`. Fokusnya bagian yang paling mahal bila salah: uang, stok, status pesanan, dan kasir. Beban yang diasumsikan adalah toko kecil: beberapa admin/kasir dan puluhan pelanggan bersamaan, ditambah cron `orders:expire` tiap 5 menit.

**Harus diperbaiki**

**A1. Status pesanan bisa ditimpa oleh proses lain** (`app/Services/OrderWorkflow.php` → `transition()`)
- **Masalah:** status dicek dari objek di memori, bukan dibaca ulang dari DB. Contoh: cron `orders:expire` sudah memuat pesanan berstatus `menunggu_verifikasi`; tepat saat itu admin menekan "Setujui" → `dibooking`; lalu cron menyimpan `kedaluwarsa`. Hasilnya pembayaran tercatat lunas tetapi pesanan kedaluwarsa, dan stok jual dikembalikan padahal barang sudah dibayar.
- **Perbaikan:** di dalam transaksi, baca ulang baris pesanan dengan `Order::whereKey($order->id)->lockForUpdate()->value('status')` lalu cek transisi dari nilai itu. Sekitar 3 baris.

**A2. Pelunasan bisa tercatat dua kali** (`OrderWorkflow::recordSettlement()`)
- **Masalah:** tidak ada transaksi atau kunci. Bila admin klik dua kali (atau dua kasir bersamaan), keduanya membaca "sisa Rp82.500" dan membuat **dua** pembayaran `pelunasan`. Pemasukan di dashboard jadi lebih besar dari uang yang sebenarnya.
- **Perbaikan:** bungkus dengan `DB::transaction` + kunci baris pesanan seperti A1, lalu hitung ulang sisa di dalamnya.

**A3. Pesanan walk-in (kasir) tidak punya catatan pembayaran** (`OrderResource/Pages/CreateOrder.php`)
- **Masalah:**
  - Membuat pesanan di panel tidak membuat baris `payments`, jadi uang tunai dari kasir **tidak masuk** widget pemasukan.
  - Untuk walk-in **beli**: "Catat Pelunasan" hanya tersedia untuk `dibooking`/`sedang_disewa`, sehingga pembayarannya tidak bisa dicatat sama sekali.
- **Perbaikan:** tambah field "Metode bayar" + "Jumlah dibayar" di form walk-in. Di `afterCreate` buat payment `lunas`/`dp` berstatus terverifikasi, lalu langsung `approvePayment`. Dengan begitu alurnya sama dengan pesanan online. Ini penting karena admin merangkap kasir.

**Sebaiknya diperbaiki**

**A4. Perbandingan uang memakai float** (`app/Models/Order.php` → `total_paid`, `remaining_payment`; `OrderWorkflow::handover()`)
- **Masalah:** jumlah DECIMAL dijumlahkan sebagai float lalu dibandingkan `> 0`. Untuk nominal bersen, sisa bisa bernilai `0.0000001`, sehingga serah terima ditolak dengan pesan "Masih ada sisa Rp0".
- **Perbaikan:** `round(max(0, (float) $this->total - $paid), 2)` (aturan §8.6).

**A5. Cek stok walk-in di luar transaksi** (`CreateOrder::beforeCreate`)
- **Masalah:** stok dicek, lalu pesanan dibuat tanpa kunci. Checkout online yang terjadi di detik yang sama bisa mengambil stok yang sama, sehingga terjadi double booking.
- **Perbaikan:** override `handleRecordCreation()` dan jalankan cek stok + simpan di dalam `DB::transaction` dengan `lockForUpdate` pada item, seperti di `CheckoutService`.

**A6. Belum ada test untuk walk-in** (`tests/Feature/AdminPanelSmokeTest.php` hanya membuka halaman)
- **Masalah:** perhitungan total walk-in, pengurangan stok jual, dan (setelah A3) pencatatan pembayaran tidak dites. Kalau rusak, tidak ada test yang gagal.
- **Perbaikan:** satu test Livewire `CreateOrder` yang mengecek `total`, `stock_total`, dan baris `payments`.

**A7. Barang hilang yang sudah diarsipkan tidak mengurangi stok** (`OrderWorkflow::processReturn()`)
- **Masalah:** `Item::whereKey(...)->decrement(...)` tidak menyertakan `withTrashed()`. Kalau barang di-soft-delete saat masih disewa lalu dilaporkan hilang, stoknya tidak berkurang, dan setelah dipulihkan stoknya salah.
- **Perbaikan:** `Item::withTrashed()->whereKey(...)`, sama seperti di `transition()`.

**Ramping (lean)**

| # | Temuan | Perbaikan | Hemat |
|---|---|---|---|
| A8 | `simplesoftwareio/simple-qrcode` tidak dipakai di mana pun (`app`, `resources`, `config`, `routes`, `tests`) | `composer remove simplesoftwareio/simple-qrcode` | −1 dependensi |
| A9 | `axios` + `resources/js/bootstrap.js` tidak dipakai (= F5) | Hapus import dan paket | −1 dependensi, −4 baris |
| A10 | File scraping di root ±2,5 MB (9 `*.py`, `google_thread.html`, `rev1.html`, `.xlsx`, 2 `.json`) | Hapus/pindahkan ke luar repo; pindahkan `google_maps_reviews_scraped.json` ke `storage/app/` | ±2,5 MB |
| A11 | `resources/views/welcome.blade.php` tidak dipakai route mana pun (= F9) | Hapus | 1 file |

**Sudah diperbaiki saat audit:** `expenses.created_by` sebelumnya **tidak pernah diisi**, sehingga kolom "Diinput Oleh" selalu kosong. Nominal pengeluaran juga bisa negatif. Keduanya sudah diperbaiki di `CreateExpense` + `minValue(1)`.

**Kesimpulan:** perbaiki A1–A3 dulu, karena ketiganya langsung memengaruhi angka uang dan stok.
**Lean:** −2 dependensi, ±2,5 MB file tidak terpakai.
**Tidak dicek:**
- view Blade satu per satu dan `resources/js/app.js` (sudah tercatat di S3/F1–F9);
- `ManageSettings` dan widget di luar alur uang;
- perilaku di MySQL/Postgres (hanya diuji di SQLite, yang mengabaikan `lockForUpdate`).

### 10.2 Keamanan
- **S3 — Toast `innerHTML`** (`resources/js/app.js` baris ±157). Server sudah aman, tetapi pesan lain (mis. nama barang dari admin) masih masuk sebagai HTML. Solusi di §11.1.
- **S7 — CSP belum dipasang.** Kendalanya:
  - ada script inline (tema, `cart.blade.php`);
  - Alpine/Livewire membutuhkan `'unsafe-eval'`.

  Kerjakan bersama F4/F6. Solusi di §11.2.
- **S10 — Konfigurasi production**: `APP_DEBUG=false`, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true` (§13).
- **S12 — Validasi URL gambar & CTA** di `ItemResource`, `PromotionResource`, dan `ManageSettings` (§11.4).
- **Audit log** (PRD A09): belum ada pencatatan siapa yang menyetujui, menolak, atau mengubah pesanan, selain kolom `verified_by` dan log akses KTP. Saran: `spatie/laravel-activitylog` dipanggil dari `OrderWorkflow`.
- **2FA admin/owner**: belum ada (Filament mendukung lewat plugin).

### 10.3 Back-end
- **P8**: pencarian `LIKE` pada kolom TEXT. Bila produk sudah ratusan, pakai FTS5 (SQLite) / `FULLTEXT` (MySQL) atau Laravel Scout.
- **P10**: driver session, cache, dan queue sebaiknya Redis di production.
- **Laporan**: export Excel/PDF (FR-26) dan laporan bulanan (FR-22/23) belum dibuat. Laporan laba-rugi harus memasukkan pengeluaran yang sekarang juga dicatat kasir.
- **View masih memanggil `Setting::get()`** di ±19 tempat. Sudah tidak berat karena di-cache, tetapi lebih rapi dengan View Composer (§11.3).

### 10.4 Front-end
Lihat tabel lengkap F1–F9 di §9.4.

### 10.5 Kebersihan repo
- Pindahkan atau hapus file scraping di root; pindahkan `google_maps_reviews_scraped.json` ke `storage/app/` atau `database/data/` lalu sesuaikan path di `CatalogController`.
- Hapus backup `database/database.backup-2026-11-27.sqlite` setelah tidak diperlukan, dan pastikan `*.sqlite` ada di `.gitignore`.
- `README.md` masih bawaan Laravel → isi dengan cara setup dan tautan ke dokumen ini.
- Tambahkan Larastan (`phpstan` level 5+) dan jalankan `./vendor/bin/pint`.

---

## 11. Best Practice untuk Pekerjaan Berikutnya (Contoh Kode)

> Pola yang sudah diterapkan (promo DB, FormRequest, CheckoutService, Policy, StockService, cache Setting, enum state machine, scheduler, analitik `terminate()`, widget `GROUP BY`) bisa langsung dibaca di file aslinya di `app/` (lihat §8). Bagian ini hanya berisi contoh untuk pekerjaan yang **belum** dikerjakan.

### 11.1 Toast tanpa `innerHTML` (S3, F8)

```js
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    toast.className = 'toast-card ...';
    toast.setAttribute('role', type === 'success' ? 'status' : 'alert');

    const title = document.createElement('h5');
    title.textContent = type === 'success' ? 'Pemberitahuan Sukses' : 'Peringatan';

    const text = document.createElement('p');
    text.textContent = message;               // tidak di-parse sebagai HTML

    const close = document.createElement('button');
    close.type = 'button';
    close.setAttribute('aria-label', 'Tutup notifikasi');
    close.addEventListener('click', () => toast.remove());

    const body = document.createElement('div');
    body.append(title, text);
    toast.append(iconTemplate(type), body, close);   // ikon dari <template> statis
    container.append(toast);
}
```
Hal yang sama berlaku untuk `submitBtn.innerHTML` (baris ±54/111). Simpan dan pulihkan konten tombol dengan `replaceChildren()` atau toggle class, bukan string HTML.

### 11.2 Content-Security-Policy dengan nonce (S7)

```php
// app/Http/Middleware/SecurityHeaders.php
public function handle(Request $request, Closure $next): Response
{
    $nonce = Str::random(24);
    Vite::useCspNonce($nonce);                  // @vite otomatis memberi nonce

    $response = $next($request);

    $dev = app()->isLocal() ? ' http://localhost:5173 ws://localhost:5173' : '';
    $csp = implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'nonce-{$nonce}'{$dev}",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' https://fonts.gstatic.com",
        "img-src 'self' data: https://images.unsplash.com",
        "connect-src 'self'{$dev}",
        "frame-ancestors 'self'",
        "form-action 'self' https://wa.me",
        "base-uri 'self'",
        "object-src 'none'",
    ]);

    // Uji dulu dengan Report-Only, setelah aman ganti ke 'Content-Security-Policy'
    $response->headers->set('Content-Security-Policy-Report-Only', $csp);
    // ... header lain yang sudah ada
    return $response;
}
```
Catatan:
- Panel Filament (Livewire/Alpine) membutuhkan `'unsafe-eval'`. Pasang CSP terpisah untuk `admin*`, atau gunakan build `@alpinejs/csp` di halaman publik.
- Script inline diberi `nonce="{{ Vite::cspNonce() }}"`.

### 11.3 View Composer untuk pengaturan

```php
// AppServiceProvider::boot()
View::composer(['layouts.app', 'frontend.*', 'pdf.*'], fn ($view) => $view->with('settings', Setting::allCached()));
```
```blade
{{ $settings['store_address'] ?? 'Jl. Merbabu No. 12, Malang' }}
```

### 11.4 Validasi URL gambar dengan allowlist (S12)

```php
// app/Rules/AllowedImageHost.php
class AllowedImageHost implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $host    = parse_url((string) $value, PHP_URL_HOST);
        $scheme  = parse_url((string) $value, PHP_URL_SCHEME);
        $allowed = array_filter(array_map('trim', explode(',', (string) Setting::get('image_domains', 'images.unsplash.com'))));

        if ($scheme !== 'https' || ! in_array($host, $allowed, true)) {
            $fail('URL gambar harus HTTPS dan berasal dari domain yang diizinkan.');
        }
    }
}
```
```php
Forms\Components\TextInput::make('image_url')->url()->rule(new AllowedImageHost)
// URL tombol/CTA: hanya path internal atau https
Forms\Components\TextInput::make('button_url')->regex('/^(\/[^\s]*|https:\/\/[^\s]+)$/')
```

### 11.5 Audit log dari satu pintu workflow

```php
// composer require spatie/laravel-activitylog
// OrderWorkflow::transition()
activity('order')
    ->performedOn($order)
    ->causedBy(auth()->user())
    ->withProperties(['from' => $from->value, 'to' => $next->value, 'note' => $note])
    ->log('status_changed');
```
Karena semua perubahan status lewat `transition()`, cukup satu baris ini untuk mencatat seluruh riwayat pesanan.

### 11.6 Hero LCP (F1)

```blade
<img src="{{ $hero }}&w=1280"
     srcset="{{ $hero }}&w=768 768w, {{ $hero }}&w=1280 1280w, {{ $hero }}&w=1920 1920w"
     sizes="100vw" width="1920" height="1080" fetchpriority="high" decoding="async" alt="...">
```

---

## 12. Testing

```bash
php artisan test            # 36 passed (165 assertions)
```

- `phpunit.xml` memakai `DB_DATABASE=:memory:`, sehingga test **tidak menyentuh** database dev.
- `tests/TestCase.php` memakai `RefreshDatabase` dengan `$seed = true`.

| File | Cakupan |
|---|---|
| `OrderFlowTest` | Alur sewa penuh (checkout → verifikasi → KTP → pelunasan → serah terima → kembali), barang hilang (stok berkurang, KTP ditahan), tolak pesanan jual (stok kembali), kedaluwarsa, double booking, harga dari DB, tanggal campur ditolak, transisi tidak valid, IDOR & file privat, login akun nonaktif, tanggal katalog tidak valid, admin tidak bisa kelola user |
| `AdminPanelSmokeTest` | Owner membuka dashboard, daftar/buat/edit pesanan, kode voucher, pengguna |
| `CartAndPromoTest` | Terapkan & hapus promo, kode tak dikenal, payload HTML ditolak, promo kedaluwarsa/kuota habis |
| `OrderTrackingSecurityTest` | Captcha wajib, wildcard `%%%%` tidak bisa bypass, 4 digit HP salah ditolak |
| `CheckoutLifecycleTest`, `CheckoutProcessSubmissionTest`, `MixedCartCheckoutTest` | Checkout per jenis, keranjang campuran, isi pesan WhatsApp (no. order, barang, durasi, kode promo, nominal dibayar) |
| `RbacAccessTest` | Admin tidak bisa buka Pengaturan Toko; admin (kasir) bisa lihat & catat pengeluaran, edit miliknya sendiri, tidak bisa edit milik orang lain atau menghapus; pelanggan ditolak; owner bisa semua |
| `AuthRequirementForRentalTest`, `RegistrationAndAuthTest`, `SearchCatalogFuzzyTest`, `ExampleTest` | Wajib login, registrasi, pencarian |

Belum ada test: walk-in `CreateOrder` (A6) dan pelunasan ganda (A2).

Setiap perbaikan baru sebaiknya disertai test, terutama untuk kasus negatif keamanan.

---

## 13. Deploy & Checklist Production

### Wajib setelah menarik perubahan ini
```bash
php artisan migrate                              # promo_codes + kolom orders.promo_code_id/discount_amount + index unik site_visits
php artisan db:seed --class=PromoCodeSeeder      # ADZRAHEMAT (Rp15.000), OUTDOOR10 (10%, maks Rp50.000)
php artisan optimize:clear
```
Cron server (tanpa ini pesanan tidak akan kedaluwarsa otomatis):
```
* * * * * php /path/ke/artisan schedule:run >> /dev/null 2>&1
```

### `.env` production
```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domain-anda.com
LOG_LEVEL=warning

DB_CONNECTION=mysql            # atau pgsql
SESSION_DRIVER=redis
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_SAME_SITE=lax
CACHE_STORE=redis
QUEUE_CONNECTION=redis
BCRYPT_ROUNDS=12
SEED_DEFAULT_PASSWORD=         # isi bila seeder akun dijalankan
```
> `APP_KEY` dipakai untuk mengenkripsi file KTP. **Jangan mengganti `APP_KEY`** selama masih ada KTP aktif, karena file lama tidak bisa dibuka lagi.

### Checklist
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `npm ci && npm run build`
- [ ] `php artisan migrate --force`
- [ ] `php artisan db:seed --class=PromoCodeSeeder --force` (sekali)
- [ ] `php artisan optimize && php artisan filament:optimize`
- [ ] `php artisan storage:link` (banner promo di disk `public`)
- [ ] Cron `schedule:run` + `queue:work` via Supervisor
- [ ] HTTPS aktif (HSTS otomatis terpasang saat request HTTPS)
- [ ] Jangan jalankan `DatabaseSeeder` tanpa `SEED_DEFAULT_PASSWORD`
- [ ] Document root = `public/` sehingga `storage/app/private` tidak bisa diakses dari web
- [ ] Backup terjadwal database + `storage/app/private` (backup KTP dienkripsi)
- [ ] OPcache aktif
- [ ] Hapus file scraping dan backup `.sqlite` dari server/repo

---

## 14. Catatan Perubahan Database Dev

Yang sudah dijalankan pada `database/database.sqlite` selama perbaikan:

| Aksi | Dampak |
|---|---|
| Backup | `database/database.backup-2026-11-27.sqlite` (diambil **sebelum** semua perubahan di bawah) |
| `php artisan migrate` | Tabel `promo_codes`; kolom `orders.promo_code_id` & `orders.discount_amount`; `site_visits.date` dinormalisasi ke `Y-m-d`, duplikat dihapus, index unik `(date, visitor_hash)` |
| `db:seed --class=PromoCodeSeeder` | Kode `ADZRAHEMAT` dan `OUTDOOR10` |
| `php artisan orders:expire` | **13 pesanan lama** `menunggu_verifikasi` yang sudah lewat `expires_at` menjadi `kedaluwarsa` |

Untuk mengembalikan keadaan semula: salin file backup ke `database/database.sqlite`, lalu jalankan `php artisan migrate` lagi (tanpa `orders:expire`).

---

## 15. Urutan Pengerjaan Berikutnya

| Prioritas | Pekerjaan | Ref |
|---|---|---|
| 1 | Kunci status & pelunasan dari proses bersamaan (A1, A2) | §10.1 |
| 2 | Pembayaran walk-in kasir + test (A3, A6) | §10.1 |
| 3 | Pembulatan uang, stok walk-in dalam transaksi, stok barang hilang yang diarsipkan (A4, A5, A7) | §8.6, §10.1 |
| 4 | Toast & tombol tanpa `innerHTML` (S3) | §11.1 |
| 5 | Pindahkan script inline ke `resources/js`, lalu CSP Report-Only → enforce (F6, S7) | §11.2 |
| 6 | Audit log pesanan & pengeluaran (A09) | §11.5 |
| 7 | Optimasi front-end (F1–F5, F7–F9) | §9.4 |
| 8 | Validasi URL gambar/CTA (S12) | §11.4 |
| 9 | Laporan & export, termasuk pengeluaran (FR-22/23/26) | — |
| 10 | (Opsional) Notifikasi WhatsApp otomatis ke pelanggan via Cloud API | §8.5 |
| 11 | Bersihkan repo & dependensi (A8–A11), README, Larastan, View Composer | §10.1, §10.5, §11.3 |
| 12 | Persiapan production: Redis, MySQL/Postgres (uji ulang `lockForUpdate`), `.env` (P10, S10) | §13 |
