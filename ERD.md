# ERD — Website Persewaan & Penjualan Alat Camping

| | |
|---|---|
| **Acuan** | PRD v0.2 (bagian 3–10) |
| **Stack** | Laravel, Filament, MySQL/MariaDB (atau PostgreSQL) |
| **Status** | Draft untuk review |

## 1. Prinsip Desain

Agar efisien dan tetap sesuai PRD:

1. **Satu tabel `orders` untuk sewa dan beli**, dibedakan kolom `type`. Aturan "1 order = 1 jenis" ditegakkan lewat kolom itu, tanpa tabel ganda.
2. **Status stok tidak disimpan.** Sesuai PRD bagian 5, status sewa dihitung per tanggal dari order aktif yang beririsan. Tidak ada tabel `stock_status` atau tabel stok harian.
3. **Rentang tanggal ada di `orders`**, bukan di `order_items`. Semua item dalam satu order dipinjam dan dikembalikan bersamaan.
4. **Harga di-snapshot** di `order_items` (`unit_price`, `item_name`) supaya riwayat tidak berubah saat harga atau nama barang diedit.
5. **Nilai turunan tidak disimpan**: total terbayar, sisa bayar, total denda. Semuanya dihitung dari `payments` dan `return_items`. Pengecualian: `late_days` dan `late_fine` disimpan sebagai snapshot karena dasar perhitungannya (tarif) bisa berubah.
6. **Tabel peran memakai bawaan `spatie/laravel-permission`**, bukan kolom `role` di `users`, supaya tidak ada dua sumber kebenaran.
7. **Keranjang tidak punya tabel** (disimpan di session/Livewire). Order baru ditulis saat submit. Jika kelak butuh keranjang lintas perangkat, tambah tabel `carts` pada fase lanjut.

## 2. Diagram

```mermaid
erDiagram
    users ||--o{ orders : "memesan (user_id)"
    users ||--o{ expenses : "mencatat (created_by)"
    categories ||--o{ items : "mengelompokkan"
    bundles ||--|{ bundle_items : "berisi"
    items ||--o{ bundle_items : "bagian dari"
    orders ||--|{ order_items : "memuat"
    items |o--o{ order_items : "dipesan"
    bundles |o--o{ order_items : "dipesan"
    orders ||--o{ payments : "dibayar lewat"
    orders ||--o| returns : "dikembalikan"
    returns ||--|{ return_items : "diperiksa"
    items ||--o{ return_items : "kondisi"
    orders ||--o| identity_documents : "verifikasi KTP"

    users {
        bigint id PK
        string name
        string email UK "nullable, unik (walk-in boleh kosong)"
        string phone "indexed"
        text address
        string password "nullable (walk-in tanpa akun login)"
        boolean is_active
        timestamp email_verified_at
        timestamps timestamps
    }
    categories {
        bigint id PK
        string name
        enum type "rental, sale"
    }
    items {
        bigint id PK
        bigint category_id FK
        string name
        enum type "rental, sale"
        decimal price "per hari (rental) / harga jual (sale)"
        int stock_total
        string image_url "https, domain allowlist"
        text description
        boolean is_active
        timestamps timestamps
        timestamp deleted_at "soft delete"
    }
    bundles {
        bigint id PK
        string name
        decimal price
        text description
        boolean is_active
        timestamp deleted_at "soft delete"
    }
    bundle_items {
        bigint id PK
        bigint bundle_id FK
        bigint item_id FK
        int qty
    }
    orders {
        bigint id PK
        string order_no UK "acak/ULID, ID publik"
        enum type "rental, sale"
        enum source "online, walkin"
        bigint user_id FK "pelanggan"
        bigint created_by FK "admin (walk-in), nullable"
        date start_date "null jika sale"
        date end_date "tanggal kembali dijanjikan, null jika sale"
        enum status "lihat bagian 4"
        string status_note "alasan ditolak/dibatalkan"
        decimal subtotal
        decimal dp_amount "0 jika bayar penuh"
        decimal total
        timestamp terms_accepted_at
        timestamp expires_at "untuk scheduler kedaluwarsa"
        timestamps timestamps
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint item_id FK "nullable, XOR bundle_id"
        bigint bundle_id FK "nullable, XOR item_id"
        string item_name "snapshot"
        int qty
        decimal unit_price "snapshot"
    }
    payments {
        bigint id PK
        bigint order_id FK
        enum kind "penuh, dp, pelunasan, denda"
        enum method "tunai, transfer, qris"
        decimal amount
        string proof_path "disk privat, nullable (tunai)"
        enum status "menunggu_verifikasi, dp, lunas, ditolak"
        bigint verified_by FK "nullable"
        timestamp verified_at
        timestamps timestamps
    }
    returns {
        bigint id PK
        bigint order_id FK "unik (1 order = 1 pengembalian)"
        date returned_date
        int late_days "snapshot"
        decimal late_fine "snapshot"
        string fine_note "alasan koreksi manual"
        bigint handled_by FK
        timestamps timestamps
    }
    return_items {
        bigint id PK
        bigint return_id FK
        bigint item_id FK
        int qty
        enum condition "baik, rusak, hilang"
        decimal fine_amount
        string note
    }
    identity_documents {
        bigint id PK
        bigint order_id FK "unik"
        string file_path "disk privat, terenkripsi"
        enum status "belum_diunggah, menunggu_cek, terverifikasi, ditolak, ditahan"
        bigint verified_by FK "nullable"
        timestamp uploaded_at
        timestamp verified_at
    }
    expenses {
        bigint id PK
        date date
        string category
        decimal amount
        text notes
        bigint created_by FK
        timestamps timestamps
    }
    site_visits {
        bigint id PK
        date date
        string visitor_hash
        string path
    }
    settings {
        string key PK "rekening, qris, wa, terms, expire_hours, image_domains"
        text value
    }
```

> `site_visits` dan `settings` sengaja berdiri sendiri (tanpa relasi). `settings` berbentuk key-value, bukan satu baris lebar, supaya menambah pengaturan baru tidak perlu migrasi.

### Tabel pendukung (bukan bagian rancangan ini)

| Tabel | Sumber |
|---|---|
| `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` | `spatie/laravel-permission` (role: `owner`, `admin`, `pelanggan`) |
| `activity_log` | `spatie/laravel-activitylog` (status, pembayaran, denda, **akses KTP**) |
| `sessions`, `jobs`, `failed_jobs`, `cache`, `password_reset_tokens` | Laravel |
| `media` (opsional) | `spatie/laravel-medialibrary` bila dipakai untuk bukti bayar/KTP |

## 3. Kamus Data Ringkas

### Relasi dan aturan kunci

| Relasi | Aturan |
|---|---|
| `order_items` → `items` / `bundles` | Tepat **satu** terisi. Pakai `CHECK ((item_id IS NULL) <> (bundle_id IS NULL))` (MySQL ≥ 8.0.16 / PostgreSQL). |
| `orders` → `users` | Pelanggan walk-in tetap berupa baris `users` (email/password boleh `NULL`, tidak bisa login). Satu model pelanggan untuk online dan walk-in, dan "daftar pelanggan tersimpan" (FR-24) otomatis lengkap. |
| `returns` → `orders` | `UNIQUE(order_id)`, hanya untuk order sewa. |
| `identity_documents` → `orders` | `UNIQUE(order_id)`, hanya untuk order sewa. Tidak dibuat saat booking (KTP tidak diminta saat booking). |
| `return_items` | Satu baris per kombinasi item + kondisi. Jika 2 tenda kembali dengan 1 baik dan 1 rusak, ada 2 baris. Item dalam bundle dicatat per item, bukan per bundle. |
| `payments.kind = denda` | Denda kerusakan dan overtime dicatat sebagai pemasukan lewat tabel yang sama (FR-18). |

### Enum status

| Kolom | Nilai |
|---|---|
| `orders.status` (sewa) | `menunggu_verifikasi` → `dibooking` → `sedang_disewa` → `selesai`; cabang `ditolak`, `kedaluwarsa`, `dibatalkan` |
| `orders.status` (beli) | `menunggu_verifikasi` → `dibayar` → `selesai`; cabang `ditolak`, `kedaluwarsa`, `dibatalkan` |
| `payments.status` | `menunggu_verifikasi`, `dp`, `lunas`, `ditolak` |
| `identity_documents.status` | `belum_diunggah`, `menunggu_cek`, `terverifikasi`, `ditolak`, `ditahan` |

Transisi status dijaga oleh state machine di model (PRD A06), bukan oleh constraint DB.

## 4. Indeks

| Tabel | Indeks | Untuk |
|---|---|---|
| `orders` | `UNIQUE(order_no)` | `/cek-pesanan`, scan QR nota |
| `orders` | `(type, status, start_date, end_date)` | hitung ketersediaan stok per tanggal |
| `orders` | `(user_id, created_at)` | "Pesanan Saya" |
| `orders` | `(status, expires_at)` | scheduler kedaluwarsa |
| `order_items` | `(order_id)`, `(item_id)`, `(bundle_id)` | join stok dan laporan barang terlaris |
| `payments` | `(order_id)`, `(status, created_at)` | antrean verifikasi, rekap pemasukan |
| `items` | `(type, is_active, category_id)` | katalog dan filter kategori |
| `users` | `UNIQUE(email)`, `(phone)` | login, validasi 4 digit terakhir HP |
| `identity_documents` | `UNIQUE(order_id)`, `(status)` | job hapus KTP otomatis |
| `expenses` | `(date)` | dashboard keuangan |
| `site_visits` | `(date, visitor_hash)` | pengunjung unik harian |
| `bundle_items` | `UNIQUE(bundle_id, item_id)` | cegah duplikasi isi paket |

## 5. Logika Stok (tanpa kolom status)

**Order aktif** untuk perhitungan stok sewa: `menunggu_verifikasi`, `dibooking`, `sedang_disewa`. Order `ditolak`, `kedaluwarsa`, `dibatalkan`, `selesai` otomatis melepas stok.

**Stok sewa** untuk item `X` pada rentang `[mulai, kembali]`:

```
tersedia(X) = items.stock_total
            − Σ qty order_items langsung (item_id = X)
            − Σ (order_items.qty × bundle_items.qty) via bundle yang memuat X
              untuk order sewa aktif dengan start_date ≤ kembali AND end_date ≥ mulai
```

- Rumus ini mengikuti PRD (jumlah semua order beririsan). Hasilnya **konservatif**: dua order yang sama-sama beririsan dengan permintaan tetapi tidak saling beririsan tetap dijumlahkan. Aman dari double-booking; jika kelak terlalu ketat, ganti dengan hitungan puncak per hari.
- Saat booking: dalam satu **DB transaction**, kunci baris `items` terkait dengan `lockForUpdate()` (urut `id` agar tidak deadlock), hitung ulang ketersediaan, lalu buat order. Ini memenuhi kriteria "tidak ada double-booking" (PRD A06, bagian 15).
- **Stok jual** tidak bergantung tanggal: `stock_total` dikurangi saat order beli dibuat dan dikembalikan bila `ditolak`/`kedaluwarsa`/`dibatalkan`. Status `Terjual`/`Stok Habis` diturunkan dari `stock_total`.
- **Barang hilang**: `items.stock_total` dikurangi sebesar qty `hilang` di `return_items` (dalam transaksi pengembalian yang sama, tercatat di `activity_log`).

## 6. Penanganan Data Sensitif

- `identity_documents.file_path` dan `payments.proof_path` menunjuk ke **disk privat**. Tidak pernah ada URL publik; akses lewat route ber-policy.
- **Hapus otomatis KTP**: saat order `selesai`, file dan baris `identity_documents` dihapus permanen (hard delete). Nilai `dihapus` pada PRD tidak perlu disimpan sebagai status karena barisnya hilang; jejaknya ada di `activity_log`. Pengecualian: `ditahan` (barang hilang) tidak dihapus sampai ditutup admin/owner.
- Scheduler juga menghapus KTP milik order `kedaluwarsa`/`ditolak`/`dibatalkan` yang sempat memiliki unggahan.
- `items.image_url` hanya diisi URL `https://` dari domain di `settings.image_domains`. Server tidak pernah mengambil URL itu (mencegah SSRF).
- `visitor_hash` pada `site_visits` berupa hash (mis. IP + user agent + salt harian), bukan IP mentah.
- Pengisian massal: `role` dan `is_active` tidak masuk `$fillable` pada alur registrasi pelanggan.

## 7. Penyesuaian terhadap PRD §7

Perubahan kecil dari tabel "Model Data (Garis Besar)" di PRD, beserta alasannya:

| Perubahan | Alasan |
|---|---|
| `users.role` dihapus | Peran dikelola `spatie/laravel-permission`, mencegah data ganda |
| `users.email` dan `password` nullable | Menampung pelanggan walk-in yang diinput admin |
| `orders` + `created_by`, `status_note`, `terms_accepted_at`, `expires_at` | Audit walk-in, alasan tolak (PRD 4.3), bukti persetujuan S&K/KTP (bagian 8), kedaluwarsa (bagian 5) |
| `order_items` + `item_name` | Snapshot nama untuk riwayat dan nota |
| `payments.kind` + nilai `penuh` | PRD hanya menyebut dp/pelunasan/denda, padahal ada opsi **Bayar Penuh** |
| `payments.proof_path` nullable | Pembayaran tunai walk-in tidak punya bukti |
| `returns` + `fine_note`, `return_items` + `qty` | Koreksi manual denda tercatat (PRD 4.5 poin 3); kondisi bisa berbeda per unit |
| `identity_documents.deleted_at` dihapus, `status` + `belum_diunggah` | Record dihapus permanen, jadi soft delete tidak berguna |
| `items`/`bundles` + `is_active`, soft delete | Barang yang sudah pernah dipesan tidak boleh dihapus keras |
| `settings` berbentuk key-value | Fleksibel untuk rekening, QRIS, WA, S&K, durasi kedaluwarsa, allowlist domain |

## 8. Keputusan Terbuka (dari PRD bagian 14)

| Pertanyaan PRD | Dampak ke skema |
|---|---|
| #3 Durasi kedaluwarsa | Disimpan di `settings.expire_hours`; `orders.expires_at` dihitung saat order dibuat. |
| #5 Pembatalan / no-show | Nilai `dibatalkan` sudah disiapkan di enum; kebijakan DP menyusul, belum perlu kolom baru. |
| #6 Siapa boleh lihat KTP | Cukup permission `view_identity_document` di Shield, tanpa perubahan skema. |
| #7 KTP saat masih ada denda | Jika KTP baru dihapus setelah denda lunas, hapus dipicu oleh "order `selesai` dan semua `payments` denda `lunas`". Tidak perlu kolom baru. |
| #4 DP belum lunas saat ambil | Dicek dari `total − Σ payments lunas/dp`; tidak ada kolom baru. |
