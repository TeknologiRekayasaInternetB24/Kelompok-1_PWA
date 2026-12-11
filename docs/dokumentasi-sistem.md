# Dokumentasi Sistem: Adzra Camping Equipment

Website sewa dan jual alat camping di Pacet, Mojokerto. Dokumen ini menjelaskan tiga hal:

1. **Alur website**: perjalanan pelanggan dari daftar sampai pesanan selesai, dan pekerjaan admin di setiap tahap.
2. **Fitur**: semua fitur, dikelompokkan per pengguna.
3. **Struktur database**: tabel, kolom penting, relasi, dan aturannya.

Isi dokumen ini diambil dari kode dan database per 9 Desember 2026 (branch `v2`). Panduan langkah demi langkah per fitur ada di [`docs/fitur/`](fitur/).

---

## Daftar isi

- [1. Gambaran umum](#1-gambaran-umum)
- [2. Peran pengguna dan hak akses](#2-peran-pengguna-dan-hak-akses)
- [3. Alur website](#3-alur-website)
  - [3.1 Alur sewa online](#31-alur-sewa-online)
  - [3.2 Alur beli online](#32-alur-beli-online)
  - [3.3 Alur walk-in di kasir](#33-alur-walk-in-di-kasir)
  - [3.4 Status pesanan](#34-status-pesanan)
  - [3.5 Status pembayaran dan KTP](#35-status-pembayaran-dan-ktp)
  - [3.6 Pengembalian dan denda](#36-pengembalian-dan-denda)
  - [3.7 Proses otomatis](#37-proses-otomatis)
- [4. Fitur](#4-fitur)
- [5. Struktur database](#5-struktur-database)
- [6. Peta halaman (route)](#6-peta-halaman-route)
- [7. Struktur kode](#7-struktur-kode)

---

## 1. Gambaran umum

| | |
|---|---|
| Framework | Laravel 12, PHP 8.2 |
| Panel admin | Filament 5 di `/admin` |
| Tampilan pelanggan | Blade + Tailwind CSS + Alpine.js |
| Database | SQLite (bisa pindah ke MySQL, lihat `reminder.md`) |
| Hak akses | spatie/laravel-permission (peran dan izin) |
| PDF nota | barryvdh/laravel-dompdf |
| Zona waktu | WIB (Asia/Jakarta) |

Website punya dua sisi:

- **Situs toko** (`/`): pengunjung melihat katalog. Pelanggan yang sudah login bisa memesan, membayar, dan memantau pesanannya.
- **Panel admin** (`/admin`): owner dan admin mengelola pesanan, stok, keuangan, dan isi website.

Semua orang masuk lewat satu halaman `/login`. Setelah login, pelanggan diarahkan ke situs toko, staf ke panel admin.

---

## 2. Peran pengguna dan hak akses

Ada tiga peran. Izinnya dibuat oleh migration `2026_12_06_000001_create_role_permissions.php`.

| Izin | Owner | Admin (kasir) | Pelanggan |
|---|:-:|:-:|:-:|
| `akses panel`: masuk ke `/admin` | ✅ | ✅ | |
| `kelola pesanan`: verifikasi bayar, cek KTP, pelunasan, pengembalian | ✅ | ✅ | |
| `hapus pesanan` | ✅ | | |
| `kelola inventaris`: tambah/ubah barang, paket, kategori, banner | ✅ | ✅ | |
| `hapus inventaris`: menyetujui penghapusan | ✅ | | |
| `kelola kode promo` | ✅ | | |
| `kelola pengeluaran`: mencatat pengeluaran | ✅ | ✅ | |
| `kelola semua pengeluaran`: ubah milik orang lain dan hapus | ✅ | | |
| `lihat laporan`: ringkasan keuangan di dasbor | ✅ | | |
| `kelola pengguna` | ✅ | | |
| `kelola pengaturan`: pengaturan toko | ✅ | | |
| `belanja`: keranjang dan checkout | | | ✅ |

Catatan:

- **Pengunjung tanpa akun** bisa melihat katalog, paket, panduan, dan cek pesanan. Untuk memesan online harus daftar dan login.
- **Admin tidak bisa menghapus inventaris langsung.** Admin menekan "Ajukan hapus", lalu owner menyetujui atau menolak.
- **Akun yang dinonaktifkan** (`is_active = false`) otomatis dikeluarkan dan tidak bisa login.
- Staf tidak bisa belanja memakai akun staf.

---

## 3. Alur website

### 3.1 Alur sewa online

```mermaid
sequenceDiagram
    actor P as Pelanggan
    participant W as Website
    actor A as Admin

    P->>W: Daftar akun (/register), lalu login
    P->>W: Pilih barang/paket + tanggal sewa, masuk keranjang
    W-->>P: Cek stok pada tanggal itu
    P->>W: Checkout: pilih bayar penuh atau DP 50%,<br/>metode transfer/QRIS, unggah bukti bayar
    W-->>P: Pesanan dibuat (Menunggu Verifikasi),<br/>pelanggan diarahkan ke WhatsApp admin
    A->>W: Cek bukti bayar → Setujui / Tolak
    W-->>P: Status: Dibooking (stok terkunci)
    P->>W: Datang ke toko, unggah foto KTP
    A->>W: Catat pelunasan (kalau tadi DP)
    A->>W: Cek KTP (cocok / minta unggah ulang)
    W-->>P: KTP cocok + lunas → otomatis Sedang Disewa,<br/>barang dibawa pelanggan
    P->>A: Mengembalikan barang
    A->>W: Proses pengembalian: kondisi barang, denda
    W-->>P: Status: Selesai, KTP dihapus otomatis
```

Penjelasan tiap langkah:

1. **Daftar akun.** Isi nama, nomor WhatsApp, email, alamat (minimal 10 huruf), dan password. Password minimal 8 karakter, harus ada huruf besar, huruf kecil, angka, dan simbol. Setelah daftar, pelanggan diarahkan ke halaman login.
2. **Isi keranjang.** Di halaman barang atau paket, pelanggan memilih jumlah dan tanggal mulai–selesai. Tanggal mulai tidak boleh sebelum hari ini. Sistem mengecek stok yang tersedia pada rentang tanggal itu.
   - Semua barang sewa dalam satu keranjang harus memakai **rentang tanggal yang sama**.
   - Keranjang sewa dan keranjang beli terpisah.
   - Keranjang disimpan di database, jadi tetap ada setelah logout dan login lagi.
3. **Kode voucher (opsional).** Pelanggan memasukkan kode promo di keranjang, dan potongannya dihitung ulang setiap kali isi keranjang berubah.
4. **Checkout.** Pelanggan memilih:
   - jenis bayar: **penuh** atau **DP 50%**;
   - metode: **transfer** atau **QRIS**;
   - bukti bayar: JPG, PNG, atau PDF, maksimal 5 MB.

   Harga, stok, diskon, dan DP dihitung ulang di server, sehingga harga yang diubah di browser tidak berpengaruh.
5. **Kirim ke WhatsApp.** Setelah pesanan dibuat, pelanggan dibawa ke WhatsApp admin dengan pesan berisi nomor pesanan, barang, tanggal, total, dan link detail pesanan.
6. **Verifikasi bayar (admin).** Admin membuka bukti bayar di panel, lalu:
   - **Setujui**: status menjadi **Dibooking**, pembayaran berstatus DP atau Lunas.
   - **Tolak**: wajib mengisi alasan. Status menjadi **Ditolak** dan stok dilepas.
7. **Unggah KTP.** Saat status Dibooking, pelanggan mengunggah foto KTP dari halaman detail pesanan. Pelanggan yang tidak membawa HP bisa memindai QR dari admin; QR ini berlaku 30 menit. File KTP disimpan **terenkripsi** di disk privat.
8. **Cek KTP (admin).** Admin mencocokkan foto dengan KTP asli. Kalau tidak cocok atau buram, pelanggan diminta mengunggah ulang dan status tetap Dibooking.
9. **Pelunasan.** Kalau pelanggan membayar DP, admin mencatat pelunasan (tunai, transfer, atau QRIS). Barang tidak boleh keluar sebelum lunas.
10. **Sedang Disewa (otomatis).** Begitu **KTP cocok** dan **pesanan lunas**, status langsung berubah menjadi **Sedang Disewa** dan barang boleh diserahkan. Tidak ada tombol tambahan:
    - sudah bayar penuh → status berubah saat KTP dinyatakan cocok;
    - masih DP → KTP dicek dulu, status berubah saat pelunasan dicatat (urutannya boleh terbalik).
11. **Pengembalian.** Lihat [3.6](#36-pengembalian-dan-denda).

### 3.2 Alur beli online

Alurnya lebih pendek, tanpa tanggal dan tanpa KTP:

1. Pelanggan menambahkan barang jual ke keranjang beli.
2. Checkout wajib **bayar penuh** (tidak ada DP) dan unggah bukti bayar. Stok barang **langsung dikurangi** saat itu.
3. Admin memverifikasi pembayaran. Status menjadi **Dibayar**.
4. Pelanggan mengambil barang, lalu admin menekan **Barang Diambil**. Status menjadi **Selesai**.

Kalau pesanan ditolak, kedaluwarsa, atau dibatalkan, stok barang jual dikembalikan.

### 3.3 Alur walk-in di kasir

Untuk pelanggan yang datang langsung ke toko. Admin membuat pesanan dari menu **Transaksi walk-in** (`/admin/orders/create`):

- Barang sewa dan barang jual **boleh dicampur dalam satu transaksi**. Sistem memecahnya menjadi dua pesanan (sewa dan beli) yang diikat oleh satu **nomor transaksi**, sehingga notanya tetap satu.
- Pelanggan membayar langsung di kasir, jadi **tidak ada tahap Menunggu Verifikasi**:
  - sewa langsung **Dibooking**, lalu pelanggan unggah KTP lewat QR. Setelah KTP cocok (dan lunas kalau DP), status otomatis **Sedang Disewa**;
  - beli langsung **Selesai** dan stok berkurang.
- Pelanggan tanpa akun tetap bisa dilayani.
- Nota PDF bisa dicetak atau dikirim ke WhatsApp pelanggan. Link nota berlaku 30 hari dan bisa dibuka tanpa login.
- Nota transaksi yang berisi sewa dicetak 2 bagian (arsip toko dan arsip pelanggan). Nota beli saja dicetak 1 bagian.

### 3.4 Status pesanan

```mermaid
stateDiagram-v2
    [*] --> MenungguVerifikasi: checkout online
    [*] --> Dibooking: walk-in sewa
    [*] --> Selesai: walk-in beli

    MenungguVerifikasi --> Dibooking: setujui (sewa)
    MenungguVerifikasi --> Dibayar: setujui (beli)
    MenungguVerifikasi --> Ditolak: tolak bukti bayar
    MenungguVerifikasi --> Kedaluwarsa: tidak diverifikasi tepat waktu
    MenungguVerifikasi --> Dibatalkan

    Dibooking --> SedangDisewa: otomatis saat KTP cocok + lunas
    Dibooking --> Dibatalkan: mis. tidak datang
    Dibayar --> Selesai: barang diambil
    Dibayar --> Dibatalkan
    SedangDisewa --> Selesai: pengembalian

    Selesai --> [*]
    Ditolak --> [*]
    Kedaluwarsa --> [*]
    Dibatalkan --> [*]
```

| Status | Kode | Arti | Mengunci stok sewa? |
|---|---|---|:-:|
| Menunggu Verifikasi | `menunggu_verifikasi` | Bukti bayar belum dicek admin | ✅ |
| Dibooking | `dibooking` | Sewa sudah dibayar, menunggu diambil | ✅ |
| Dibayar | `dibayar` | Pembelian sudah dibayar, menunggu diambil | |
| Sedang Disewa | `sedang_disewa` | Barang sedang dibawa pelanggan | ✅ |
| Selesai | `selesai` | Barang sudah kembali / sudah diambil | |
| Ditolak | `ditolak` | Bukti bayar tidak valid | |
| Kedaluwarsa | `kedaluwarsa` | Tidak diverifikasi sampai batas waktu | |
| Dibatalkan | `dibatalkan` | Dibatalkan admin, wajib dengan alasan | |

Aturan perpindahan status ada di `app/Enums/OrderStatus.php` (`canTransitionTo`), dan perpindahan yang tidak sesuai aturan ditolak. Saat admin membatalkan pesanan, admin juga menandai apakah uang dikembalikan ke pelanggan. Kalau tidak dikembalikan, DP dianggap hangus dan tetap dihitung sebagai pemasukan.

### 3.5 Status pembayaran dan KTP

**Pembayaran** (`payments.status`):

| Status | Arti | Dihitung sebagai pemasukan? |
|---|---|:-:|
| `menunggu_verifikasi` | Bukti bayar belum dicek | |
| `dp` | DP 50% sudah diterima | ✅ |
| `lunas` | Sudah dibayar penuh | ✅ |
| `ditolak` | Bukti bayar ditolak | |
| `dikembalikan` | Pesanan batal, uang dikembalikan | |

Satu pesanan bisa punya beberapa pembayaran dengan jenis (`kind`) berbeda: `penuh`, `dp`, `pelunasan`, dan `denda`.

**KTP** (`identity_documents.status`):

| Status | Arti |
|---|---|
| `menunggu_cek` | Sudah diunggah, belum dicek admin |
| `terverifikasi` | Cocok dengan KTP asli |
| `ditolak` | Tidak cocok / buram, pelanggan boleh unggah ulang |
| `ditahan` | Ada barang hilang. KTP disimpan sampai urusan selesai, lalu admin menekan "Kembalikan & Hapus KTP" |

File KTP **dihapus otomatis** saat pesanan mencapai status akhir (Selesai, Ditolak, Kedaluwarsa, Dibatalkan), kecuali KTP sedang ditahan.

### 3.6 Pengembalian dan denda

Admin mengisi form **Proses Kembali** saat barang dikembalikan:

1. **Tanggal kembali.** Sistem menghitung hari keterlambatan.
2. **Denda terlambat** = tarif sewa per hari × jumlah hari terlambat. Angkanya bisa dikoreksi admin dengan catatan.
3. **Per barang**: jumlah yang kembali, kondisi (**baik / rusak / hilang**), dan denda kerusakan atau penggantian.
4. **Metode bayar denda**: tunai, transfer, atau QRIS. Denda dicatat sebagai pembayaran jenis `denda`.

Akibatnya:

- Barang **hilang** mengurangi `stock_total` barang itu, dan KTP **ditahan**.
- Jumlah yang diisi tidak boleh melebihi jumlah yang disewa.
- Pesanan menjadi **Selesai**.

### 3.7 Proses otomatis

| Proses | Kapan | Apa yang terjadi |
|---|---|---|
| `orders:expire` | Setiap 5 menit (scheduler) | Pesanan yang masih Menunggu Verifikasi melewati `expires_at` menjadi **Kedaluwarsa** dan stoknya dilepas. Batas waktunya diatur di pengaturan `expire_hours` (default 6 jam). |
| Mulai sewa | Saat kasir menandai KTP cocok atau mencatat pelunasan | Sewa Dibooking yang KTP-nya terverifikasi dan sudah lunas langsung menjadi **Sedang Disewa**. Logika: `OrderWorkflow::startRentalIfReady()`. Rincian di [kelola-pesanan.md](fitur/kelola-pesanan.md#cara-kerja-sewa-otomatis-jadi-sedang-disewa). |
| Hapus KTP | Saat pesanan mencapai status akhir | File KTP dihapus dari disk |
| Catat kunjungan | Setiap halaman dibuka | Satu baris per pengunjung per hari di `site_visits` untuk grafik dasbor |

Agar `orders:expire` berjalan di server, cron perlu menjalankan `php artisan schedule:run` setiap menit.

---

## 4. Fitur

### 4.1 Pengunjung (tanpa login)

| Fitur | Halaman | Keterangan |
|---|---|---|
| Beranda | `/` | Banner promo, barang unggulan, ulasan Google, info toko |
| Katalog | `/katalog` | Cari (boleh sebagian kata), filter kategori dan jenis sewa/beli |
| Detail barang | `/katalog/item/{slug}` | Harga, stok, deskripsi, form tambah ke keranjang |
| Paket bundle | `/paket`, `/paket/{slug}` | Beberapa barang sewa dalam satu paket dengan harga paket |
| Panduan | `/panduan` | Cara sewa dan beli |
| Cek pesanan | `/cek-pesanan` | Nomor pesanan + 4 digit terakhir nomor HP. Dilindungi rate limit dan penyaring bot |
| Daftar / Masuk | `/register`, `/login` | Satu halaman login untuk pelanggan dan staf |
| Mode gelap | semua halaman | Pilihan disimpan di browser |

### 4.2 Pelanggan (login)

| Fitur | Halaman | Keterangan |
|---|---|---|
| Keranjang sewa dan beli | `/cart` | Dua keranjang terpisah, tersimpan di akun |
| Kode voucher | `/cart` | Potongan rupiah atau persen, dengan minimal belanja dan batas pemakaian |
| Checkout | `/checkout?type=rental` atau `?type=sale` | Bayar penuh atau DP 50% (sewa), unggah bukti bayar |
| Akun saya | `/akun` | Keranjang, pesanan berjalan, dan riwayat |
| Detail pesanan | `/pesanan/{nomor}` | Status, timeline, rincian bayar, unggah KTP |
| Nota PDF | `/pesanan/{nomor}/nota` | Unduh nota |

Pelanggan hanya bisa melihat pesanannya sendiri (`OrderPolicy`).

### 4.3 Admin dan owner (panel `/admin`)

| Menu | Grup | Isi |
|---|---|---|
| Dasbor | | Antrean kasir, jadwal ambil/kembali hari ini, pesanan terbaru, grafik pemasukan 7 hari, grafik pengunjung 7 hari, asal pengunjung. Ringkasan keuangan bulan ini hanya untuk owner. |
| Kelola Pesanan | Transaksi & Operasional | Daftar pesanan online dan walk-in, dengan filter "KTP belum dicek", "Siap diambil", dan "Harus kembali hari ini / terlambat" |
| Transaksi walk-in | Transaksi & Operasional | Buat pesanan kasir (sewa dan beli dicampur) |
| Alat & Barang | Inventaris & Toko | Barang sewa/jual, harga, stok, foto |
| Paket Bundle | Inventaris & Toko | Paket berisi beberapa barang |
| Kategori | Inventaris & Toko | Kategori sewa atau jual |
| Banner Promo & Iklan | Inventaris & Toko | Banner di beranda, dengan urutan tampil |
| Kode Voucher | Inventaris & Toko | Hanya owner |
| Pengeluaran Toko | Keuangan & Laporan | Catat pengeluaran (operasional, perawatan, aset, gaji, lainnya) beserta kas pembayarnya |
| Pengguna & Otoritas | | Kelola akun dan peran. Hanya owner |
| Pengaturan | | Nama toko, alamat, WhatsApp, rekening bank, gambar QRIS, syarat dan ketentuan, teks dan gambar hero beranda, media sosial, batas waktu verifikasi. Hanya owner |

Aksi pada satu pesanan (tombol yang muncul sesuai statusnya):

| Aksi | Muncul saat |
|---|---|
| Bukti Bayar | Ada bukti bayar |
| Verifikasi Bayar (setujui / tolak) | Menunggu Verifikasi |
| QR Unggah KTP | Sewa yang sedang menerima unggahan KTP |
| Cek KTP | KTP sudah diunggah dan belum dicek. Kalau sudah lunas, status langsung Sedang Disewa |
| Catat Pelunasan | Dibooking / Sedang Disewa dan masih ada sisa |
| Serah Terima (manual) | Hanya untuk pesanan lama yang sudah lunas dan KTP-nya cocok tapi masih Dibooking |
| Barang Diambil | Pembelian berstatus Dibayar |
| Proses Kembali | Sedang Disewa |
| Kembalikan & Hapus KTP | KTP ditahan |
| Batalkan (wajib alasan) | Menunggu Verifikasi, Dibooking, Dibayar |
| Cetak Nota / Kirim Nota ke WA | Selalu |

### 4.4 Keamanan

- Password di-hash, login dibatasi 10 percobaan per menit dan daftar 5 per menit.
- Peran dan status aktif ditetapkan server, tidak pernah diambil dari input form.
- File KTP dan bukti bayar disimpan di disk privat dan hanya bisa dibuka staf lewat `/internal/files/...`. File KTP juga dienkripsi.
- Link nota dan link unggah KTP memakai tanda tangan digital dan punya masa berlaku.
- Header keamanan (`SecurityHeaders`) di setiap respons.
- Klik dua kali di tombol uang (pelunasan, pengembalian) tidak membuat pembayaran tercatat dua kali.
- Setiap request punya ID unik di log (`AssignRequestId`), dan log ditulis dalam format JSON.

---

## 5. Struktur database

### 5.1 Diagram relasi

```mermaid
erDiagram
    users ||--o| carts : "punya"
    users ||--o{ orders : "memesan"
    users ||--o{ orders : "membuat (kasir)"
    users ||--o{ expenses : "mencatat"

    categories ||--o{ items : "berisi"
    bundles ||--o{ bundle_items : "berisi"
    items ||--o{ bundle_items : "masuk paket"

    promo_codes ||--o{ orders : "dipakai"
    orders ||--o{ order_items : "berisi"
    items ||--o{ order_items : ""
    bundles ||--o{ order_items : ""
    orders ||--o{ payments : "dibayar"
    orders ||--o| identity_documents : "KTP"
    orders ||--o| returns : "dikembalikan"
    returns ||--o{ return_items : "rincian"
    items ||--o{ return_items : ""

    users {
        int id PK
        string name
        string email UK
        string phone
        text address
        bool is_active
    }
    categories {
        int id PK
        string name
        string slug UK
        string type "rental/sale"
    }
    items {
        int id PK
        int category_id FK
        string name
        string slug UK
        string type "rental/sale"
        decimal price
        int stock_total
        bool is_active
    }
    bundles {
        int id PK
        string name
        string slug UK
        decimal price
        bool is_active
    }
    bundle_items {
        int bundle_id FK
        int item_id FK
        int qty
    }
    orders {
        int id PK
        string order_no UK
        string transaction_no
        string type "rental/sale"
        string source "online/walkin"
        int user_id FK
        date start_date
        date end_date
        string status
        decimal subtotal
        decimal discount_amount
        decimal dp_amount
        decimal total
        datetime expires_at
    }
    order_items {
        int order_id FK
        int item_id FK
        int bundle_id FK
        string item_name
        int qty
        decimal unit_price
    }
    payments {
        int order_id FK
        string kind "penuh/dp/pelunasan/denda"
        string method "transfer/qris/tunai"
        decimal amount
        string status
        string proof_path
    }
    identity_documents {
        int order_id FK,UK
        string file_path
        string status
    }
    returns {
        int order_id FK,UK
        date returned_date
        int late_days
        decimal late_fine
    }
    return_items {
        int return_id FK
        int item_id FK
        int qty
        string condition "baik/rusak/hilang"
        decimal fine_amount
    }
    promo_codes {
        int id PK
        string code UK
        string type "fixed/percent"
        int value
        int usage_limit
        int used_count
    }
    carts {
        int user_id FK,UK
        json rental_items
        json sale_items
        json applied_promo
    }
    expenses {
        int id PK
        date date
        string category
        decimal amount
        string payment_method
        int created_by FK
    }
```

### 5.2 Tabel utama

Tanda: **PK** kunci utama, **FK** kunci asing, **UK** harus unik, **!** wajib diisi.

#### `users`: akun pelanggan dan staf
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | integer PK | |
| name | varchar ! | Nama lengkap |
| email | varchar UK | Untuk login |
| phone | varchar | Nomor WhatsApp dengan kode negara, mis. `+6281…`. Unik |
| address | text | Alamat domisili |
| password | varchar | Hash bcrypt |
| is_active | boolean ! | `false` = tidak bisa login |
| email_verified_at, remember_token | | Bawaan Laravel |

Peran disimpan di tabel `roles` dan `model_has_roles` (spatie/laravel-permission).

#### `categories`: kategori barang
| Kolom | Tipe | Keterangan |
|---|---|---|
| name, slug (UK) | varchar ! | |
| type | varchar ! | `rental` atau `sale` |
| delete_requested_by, delete_requested_at | | Pengajuan hapus oleh admin, menunggu owner |

#### `items`: barang sewa atau jual
| Kolom | Tipe | Keterangan |
|---|---|---|
| category_id | FK → categories ! | |
| name, slug (UK) | varchar ! | |
| type | varchar ! | `rental` atau `sale` |
| price | decimal ! | Sewa: harga per hari. Jual: harga satuan |
| stock_total | integer ! | Jumlah fisik. Stok sewa yang tersedia dihitung per tanggal |
| image_url, description | | |
| is_active | boolean ! | Tidak aktif = disembunyikan dari katalog |
| deleted_at | datetime | Soft delete |
| delete_requested_by/at | | Pengajuan hapus |

#### `bundles` dan `bundle_items`: paket sewa
- `bundles`: name, slug (UK), price (harga paket per hari), image_url, description, is_active, soft delete, pengajuan hapus.
- `bundle_items`: `bundle_id` + `item_id` + `qty`. Pasangan (bundle_id, item_id) unik.

#### `orders`: pesanan
| Kolom | Tipe | Keterangan |
|---|---|---|
| order_no | varchar UK ! | Contoh `ADZ-RT-CXRQUE32` (sewa) atau `ADZ-SL-…` (beli) |
| transaction_no | varchar | Mengikat pesanan sewa dan beli dari satu transaksi walk-in |
| type | varchar ! | `rental` atau `sale` |
| source | varchar ! | `online` atau `walkin` |
| user_id | FK → users ! | Pemesan |
| created_by | FK → users | Kasir yang membuat (walk-in) |
| start_date, end_date | date | Hanya untuk sewa |
| status | varchar ! | Lihat [3.4](#34-status-pesanan) |
| status_note | text | Alasan tolak/batal, catatan |
| subtotal | decimal ! | Sebelum diskon |
| promo_code_id | FK → promo_codes | |
| discount_amount | decimal ! | Potongan voucher |
| dp_amount | decimal ! | 50% total bila DP, 0 bila bayar penuh |
| total | decimal ! | subtotal − diskon |
| terms_accepted_at | datetime | Persetujuan syarat dan ketentuan |
| expires_at | datetime | Batas verifikasi; lewat = Kedaluwarsa |

#### `order_items`: barang dalam pesanan
| Kolom | Tipe | Keterangan |
|---|---|---|
| order_id | FK → orders ! | |
| item_id / bundle_id | FK | Salah satu terisi |
| item_name | varchar ! | Nama disalin saat pesan, jadi tetap terbaca walau barang diubah/dihapus |
| qty | integer ! | |
| unit_price | decimal ! | Harga saat pesan |

#### `payments`: pembayaran
| Kolom | Tipe | Keterangan |
|---|---|---|
| order_id | FK → orders ! | |
| kind | varchar ! | `penuh`, `dp`, `pelunasan`, `denda` |
| method | varchar ! | `transfer`, `qris`, `tunai` |
| amount | decimal ! | |
| proof_path | varchar | Bukti bayar di disk privat |
| status | varchar ! | Lihat [3.5](#35-status-pembayaran-dan-ktp) |
| verified_by, verified_at | | Admin yang memverifikasi |

Index unik parsial `payments_one_settlement` memastikan satu pesanan hanya punya satu `pelunasan`. Index ini hanya ada di SQLite/PostgreSQL; untuk MySQL lihat `reminder.md`.

#### `identity_documents`: KTP
| Kolom | Tipe | Keterangan |
|---|---|---|
| order_id | FK → orders, UK ! | Satu KTP per pesanan |
| file_path | varchar ! | File terenkripsi di disk privat |
| status | varchar ! | Lihat [3.5](#35-status-pembayaran-dan-ktp) |
| uploaded_at, verified_by, verified_at | | |

#### `returns` dan `return_items`: pengembalian
- `returns`: `order_id` (UK, satu pengembalian per pesanan), returned_date, late_days, late_fine, fine_note, handled_by.
- `return_items`: return_id, item_id, qty, condition (`baik`/`rusak`/`hilang`), fine_amount, note.

#### `promo_codes`: kode voucher
| Kolom | Keterangan |
|---|---|
| code (UK) | Kode yang diketik pelanggan |
| type, value | `fixed` = potongan rupiah, `percent` = persen |
| max_discount | Batas potongan untuk tipe persen |
| min_subtotal | Minimal belanja |
| usage_limit, used_count | Batas dan jumlah pemakaian |
| starts_at, ends_at, is_active | Masa berlaku |

#### Tabel pendukung
| Tabel | Isi |
|---|---|
| `carts` | Keranjang per pengguna (`user_id` unik): isi sewa, isi beli, dan promo dalam JSON |
| `expenses` | Pengeluaran: tanggal, kategori, jumlah, kas pembayar (`payment_method`), catatan, pencatat |
| `promotions` | Banner beranda: judul, subjudul, gambar, badge, tombol, urutan, aktif |
| `settings` | Pengaturan toko dalam bentuk key–value (lihat 4.3) |
| `site_visits` | Kunjungan harian: tanggal, hash pengunjung (unik per hari), halaman, referrer, kota, perangkat, utm_source |
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | Peran dan izin (spatie/laravel-permission) |
| `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, `migrations` | Bawaan Laravel |

### 5.3 Aturan hapus data

| Jika dihapus | Akibat |
|---|---|
| User | Pesanan, keranjangnya ikut terhapus (cascade). Kolom pencatat lain (verified_by, created_by, handled_by) menjadi kosong |
| Pesanan | Barang pesanan, pembayaran, KTP, dan data pengembalian ikut terhapus |
| Barang / paket | Soft delete, jadi riwayat tetap utuh. Di `order_items` hanya referensinya yang dikosongkan; nama dan harga tetap tersimpan |
| Kategori | Barang di dalamnya ikut terhapus. Karena itu penghapusan lewat persetujuan owner |

### 5.4 Cara menghitung stok sewa

Stok sewa tidak disimpan per tanggal, tapi dihitung saat dibutuhkan (`app/Services/StockService.php`):

```
tersedia = stock_total − jumlah qty pesanan aktif yang tanggalnya beririsan
```

"Pesanan aktif" berarti status Menunggu Verifikasi, Dibooking, atau Sedang Disewa. Barang yang disewa lewat paket ikut dihitung sesuai `bundle_items.qty`. Ketersediaan paket ditentukan oleh barang di dalamnya yang stoknya paling sedikit.

Stok barang **jual** langsung dikurangi dari `stock_total` saat checkout, dan dikembalikan kalau pesanan gagal.

---

## 6. Peta halaman (route)

**Situs toko**

| Method | URL | Akses | Fungsi |
|---|---|---|---|
| GET | `/` | Publik | Beranda |
| GET | `/katalog`, `/katalog/item/{slug}` | Publik | Katalog dan detail barang |
| GET | `/paket`, `/paket/{slug}` | Publik | Paket bundle |
| GET | `/panduan` | Publik | Panduan |
| GET/POST | `/cek-pesanan` | Publik | Lacak pesanan |
| GET/POST | `/login`, `/register` | Tamu | Masuk dan daftar |
| POST | `/logout` | Login | Keluar |
| GET | `/cart` | Pelanggan | Keranjang |
| POST | `/cart/add`, `/cart/remove`, `/cart/clear` | Pelanggan | Ubah keranjang |
| POST | `/cart/promo/apply`, `/cart/promo/remove` | Pelanggan | Voucher |
| GET | `/checkout` | Pelanggan | Halaman checkout |
| POST | `/checkout/process` | Pelanggan | Buat pesanan |
| GET | `/akun` | Pelanggan | Akun saya |
| GET | `/pesanan/{order_no}` | Pemilik pesanan | Detail pesanan |
| GET | `/pesanan/{order_no}/nota` | Pemilik pesanan | Nota PDF |
| POST | `/pesanan/{order_no}/upload-ktp` | Pemilik pesanan | Unggah KTP |
| GET | `/nota/{order_no}` | Link bertanda tangan (30 hari) | Nota untuk pelanggan walk-in |
| GET/POST | `/ktp/{order_no}` | Link bertanda tangan (30 menit) | Unggah KTP lewat QR |
| GET | `/internal/files/ktp/{id}`, `/internal/files/proof/{id}` | Staf | Lihat KTP dan bukti bayar |

**Panel admin**: semua di bawah `/admin`, misalnya `/admin/orders`, `/admin/items`, `/admin/bundles`, `/admin/categories`, `/admin/promotions`, `/admin/promo-codes`, `/admin/expenses`, `/admin/users`.

---

## 7. Struktur kode

```
app/
├── Console/Commands/ExpireOrders.php   pesanan kedaluwarsa (tiap 5 menit)
├── Enums/                              OrderStatus, PaymentStatus, KtpStatus
├── Filament/
│   ├── Pages/                          Dasbor, Pengaturan
│   ├── Resources/                      menu panel admin (pesanan, barang, dst.)
│   ├── Widgets/                        kartu dan grafik dasbor
│   └── DeleteApproval.php              alur ajukan–setujui hapus
├── Http/
│   ├── Controllers/                    halaman situs toko
│   ├── Middleware/                     keamanan, ID request, catat kunjungan
│   └── Requests/                       validasi form
├── Models/                             tabel database
├── Policies/                           siapa boleh apa
├── Services/
│   ├── CartService.php                 keranjang
│   ├── CheckoutService.php             membuat pesanan online
│   ├── OrderWorkflow.php               semua perubahan status pesanan
│   ├── StockService.php                hitung stok sewa per tanggal
│   └── KtpStorage.php                  simpan, baca, hapus KTP terenkripsi
└── Support/NotaLink.php                link nota bertanda tangan
database/migrations/                    struktur tabel
resources/views/frontend/               halaman situs toko
resources/views/pdf/                    nota PDF
routes/web.php                          daftar URL
routes/console.php                      jadwal otomatis
tests/Feature/                          117 tes otomatis
```

Aturan penting: **semua perubahan status pesanan lewat `OrderWorkflow`**. Controller dan panel admin tidak mengubah kolom `status` secara langsung, supaya aturan perpindahan status, stok, dan KTP selalu dijalankan.
