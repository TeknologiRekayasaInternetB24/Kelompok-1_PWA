# Status Pengerjaan v2: Adzra Camping Equipment

> Per 6 Desember 2026. Lanjutan dari [`dokumentasiv1.md`](dokumentasiv1.md). Berikutnya: [`dokumentasiv3.md`](dokumentasiv3.md).
> Branch: `features/swipe-loader-keamanan` (belum di-commit).
>
> Tes: `php artisan test`: **113 lulus (2376 assertions)**. Laravel 12.75, Filament 5.12, Livewire 4.

---

## Ringkasan

| Area | Yang berubah di v2 |
|---|---|
| Filament | Naik dari v3 ke **v5**. Tema admin memakai Tailwind v4, situs pelanggan tetap Tailwind v3 (Safari lama). |
| Hak akses | Memakai **spatie/laravel-permission**. Kode hanya bertanya `can('izin')`, tidak ada nama peran yang ditulis manual. |
| Staf | Akun owner dan admin tidak bisa belanja (keranjang, checkout, akun pelanggan). |
| Hapus data | Barang, paket, kategori, dan banner: admin **mengajukan**, owner **menyetujui** atau menolak. |
| Audit kode | 10 temuan backend diperbaiki (status basi, catat ganda, pengembalian, dana kembali, dan lainnya). |
| Audit JavaScript | 7 temuan situs pelanggan diperbaiki (rekening checkout, promo berkutip, cookie, dan lainnya). |
| Frontend | Judul ulasan "Kata Pelanggan Kami", carousel bisa digeser manual, hero rapi di HP. |

---

## 1. Hak akses (satu tabel)

Semua pembagian akses ada di satu file: `database/migrations/2026_12_06_000001_create_role_permissions.php`.

| Izin | Owner | Admin | Pelanggan |
|---|:-:|:-:|:-:|
| akses panel | ✅ | ✅ | |
| kelola pesanan | ✅ | ✅ | |
| hapus pesanan | ✅ | | |
| kelola inventaris | ✅ | ✅ | |
| hapus inventaris (menyetujui hapus) | ✅ | | |
| kelola kode promo | ✅ | | |
| kelola pengeluaran | ✅ | ✅ | |
| kelola semua pengeluaran | ✅ | | |
| lihat laporan | ✅ | | |
| kelola pengguna | ✅ | | |
| kelola pengaturan | ✅ | | |
| belanja | | | ✅ |

- Pelanggan hanya bisa membuka pesanannya sendiri. Ini dijaga oleh `OrderPolicy` dan diuji di `AccessMatrixTest`.
- Akun staf yang dinonaktifkan langsung dikeluarkan, sebelum izin dan data dicek.
- `AccessMatrixTest` membuka 41 URL × 5 jenis pengguna (tamu, pelanggan, admin, owner, admin nonaktif).

## 2. Persetujuan hapus

- Admin menekan **Ajukan hapus**. Data tetap tampil di situs sampai owner memutuskan.
- Owner melihat jumlah pengajuan di menu, lalu memilih **Setujui hapus** atau **Tolak hapus**.
- Kategori yang masih berisi barang tidak bisa dihapus siapa pun, karena menghapusnya ikut menghapus barang. Owner tetap bisa menolak pengajuannya.
- Kode: `app/Filament/DeleteApproval.php`, `app/Policies/InventoryPolicy.php`, `app/Models/Concerns/HasDeleteRequest.php`.

## 3. Perbaikan hasil audit backend

| No | Masalah | Perbaikan |
|---|---|---|
| 1 | Pesanan yang baru disetujui bisa tertimpa "Kedaluwarsa" oleh tugas terjadwal | `OrderWorkflow::transition()` membaca ulang status di dalam transaksi. Status hanya diubah bila di database masih sama dengan yang dicek. |
| 2 | Klik dua kali "Catat Pelunasan" mencatat uang dua kali | Pengecekan dipindah ke dalam transaksi. Database juga menolak pelunasan kedua (index `payments_one_settlement`). |
| 3 | Pengajuan hapus kategori bisa macet | "Tolak hapus" memakai izin `hapus inventaris`. |
| 4 | Mengubah isi paket mengubah booking yang sudah ada | Isi paket terkunci selama paket masih punya pesanan aktif. |
| 5 | Jumlah barang "hilang" tidak dibatasi | Hanya barang milik pesanan, paling banyak sejumlah yang disewa (`Order::rentedItems()`). |
| 6 | Pesanan batal yang uangnya dikembalikan tetap dihitung pemasukan | Pilihan "Uang dikembalikan" di form batal. Status pembayaran `dikembalikan` tidak dihitung pemasukan. |
| 7 | Tidak ada tes untuk kasus di atas | `tests/Feature/AuditFixesTest.php`. |
| 8 | Filter kategori katalog tertinggal 1 jam | Cache dihapus. |
| 9 | Menambah barang sewa yang sama menimpa jumlah | Jumlah ditambahkan, sama seperti barang jual. |
| 10 | Kode tidak terpakai | `Bundle::availableStockForDates` dihapus. |

**Database (masih SQLite):** `busy_timeout` 5 detik dan mode WAL (`config/database.php`).
Langkah saat pindah ke MySQL ada di [`reminder.md`](reminder.md).

## 4. Perbaikan hasil audit JavaScript situs pelanggan

| No | Masalah | Perbaikan |
|---|---|---|
| 1 | Checkout menampilkan nomor rekening contoh (BCA 123-456-7890 dan lainnya) dan NMID QRIS palsu | Rekening diambil dari **Pengaturan → Informasi Rekening Bank**. Kalau kosong, pelanggan diminta menghubungi admin. Pilihan metode tinggal Transfer dan QRIS. |
| 2 | Keranjang tidak berjalan bila deskripsi promo memuat tanda kutip ("Promo Jum'at") | Data promo dimasukkan ke JavaScript lewat `@js(...)`. |
| 3 | Penolakan cookie terlupa setelah 30 hari | Cookie tolak berlaku 1 tahun, sama dengan cookie setuju. |
| 4 | "Hapus voucher" diam saja bila gagal | Muncul pesan error. |
| 5 | "Tersalin!" muncul walau gagal menyalin | Tombol salin dihapus. Teks rekening bisa dipilih dengan satu ketukan (`select-all`). |
| 6 | Ada dua penjaga klik ganda di tombol keranjang | Cukup tombol yang dinonaktifkan. |
| 7 | Tema diterapkan dua kali | Cukup skrip di `<head>`. |

> **Wajib sebelum dipakai pelanggan:** isi **Pengaturan → Informasi Rekening Bank** dengan rekening asli toko,
> dan ganti **URL Gambar QRIS** (isi bawaan masih foto contoh dari seeder).

---

## Cara deploy perubahan v2

1. `composer install`
2. `php artisan migrate`: tiga migrasi baru (izin, kolom pengajuan hapus, pengaman pelunasan).
3. `npm run build`: membangun situs (`public/build`) dan tema admin (`public/build-admin`).
4. Isi rekening dan QRIS di Pengaturan.

Mode WAL membuat file `database.sqlite-wal` dan `database.sqlite-shm`. Ikutkan keduanya bila menyalin database saat aplikasi berjalan.

## Belum dikerjakan

- Owner bisa menjadikan pengguna lain owner. Belum ada keputusan apakah ini perlu dibatasi.
- Bahasa panel admin masih Inggris (`APP_LOCALE=en`): "Search", "New item".
- Pindah ke MySQL: ikuti [`reminder.md`](reminder.md).
- Belum diuji: dua permintaan yang benar-benar bersamaan (perbaikan backend nomor 1–2), carousel galeri beranda, uji langsung di HP sungguhan, dan setelan production (`APP_DEBUG`, HTTPS).
