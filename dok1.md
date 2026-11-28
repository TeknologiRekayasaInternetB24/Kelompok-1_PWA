# Laporan uji fitur — 29 November 2026

Branch yang diuji: `features/frontend-camping-vibe`. Branch ini berisi semua PR yang masih terbuka, kecuali PR #4 (pengeluaran):

- PR #2: dasbor
- PR #3: walk-in
- PR #6: login terpadu

## Cara menguji

| Cara | Hasil |
|---|---|
| `php artisan test`: semua test otomatis | **68 lulus**, 0 gagal |
| `PageCrawlTest` (baru): membuka setiap halaman sebagai tamu, pelanggan, admin, dan owner | Tidak ada halaman error (5xx) atau hilang (404) |
| Browser Chrome di ukuran HP (390 px), 8 halaman publik | Tidak ada error JavaScript; tidak ada halaman yang melebar ke samping |
| Uji langsung carousel ulasan di browser | Bergeser tiap 5 detik; tombol jeda bekerja; berhenti saat kursor di atasnya |
| Uji langsung layar muat | Muncul saat pindah halaman, hilang setelah halaman siap |
| Membaca `storage/logs/laravel.log` | Error lama (20 Nov) sudah tidak bisa terjadi di kode sekarang |

## Bug yang ditemukan

### 1. Zona waktu masih UTC, jadi "hari ini" salah selama 7 jam setiap malam — **sudah diperbaiki (PR #8)**

- **Masalah:** di `.env` tertulis `APP_TIMEZONE=UTC`, sedangkan toko memakai WIB (UTC+7). Antara pukul 00.00 dan 07.00 WIB, aplikasi masih menganggap hari ini adalah tanggal kemarin.
- **Bukti:** pada 29 Nov pukul 00.30 WIB, sewa yang mulai **28 Nov (kemarin)** diterima oleh validasi "tanggal tidak boleh lewat".
- **Dampak:**
  - Pelanggan online dan kasir walk-in bisa memilih tanggal sewa kemarin.
  - Angka "hari ini" di dasbor dan tanggal di nota bergeser.
- **Dampak lain yang ikut beres:** kode promo yang diatur berakhir pukul 23.59 dulu baru benar-benar berakhir pukul 06.59 WIB keesokan harinya.
- **Perbaikan:**
  - Aplikasi memakai `Asia/Jakarta`, baik di `config/app.php`, `.env.example`, `phpunit.xml`, maupun `.env` lokal.
  - Migrasi `000100` menggeser waktu lama yang ditulis sistem +7 jam. Jam promo yang diketik owner tidak digeser.
  - Diuji: pukul 00.30 WIB, sewa mulai kemarin sekarang ditolak (`TimezoneTest`).

### 2. Lokasi toko tertulis "Malang", padahal toko ada di Pacet, Mojokerto — **sudah diperbaiki sebagian**

| Tempat | Status |
|---|---|
| Judul tab beranda ("… di Malang") | ✅ Diperbaiki: "… di Pacet, Mojokerto" |
| Kop nota PDF ("… Outdoor Malang") | ✅ Diperbaiki: kata "Malang" dihapus |
| Subjudul hero di database ("… terpercaya di Malang …") | ⚠️ Ubah sendiri di **Pengaturan Toko → Hero**. Ini isian owner, jadi tidak saya ubah. |
| Alamat bawaan di seeder (`Jl. Merbabu No. 12, Malang`) | ⚠️ Hanya terpakai di instalasi baru. Alamat di database kamu sudah benar (Pacet). |

### 3. Carousel ulasan bergeser tidak pas dan salah hitung di tablet — **sudah diperbaiki**

- **Masalah 1:** setiap kali bergeser, kartu meleset beberapa piksel, karena jarak antarkartu tidak ikut dihitung. Setelah beberapa geseran, kartu terpotong di tepi.
- **Masalah 2:** di lebar layar 640–767 px, tampil 2 kartu tetapi carousel menghitungnya 1. Hasilnya ada geseran yang kosong.
- **Masalah 3:** jumlah kartu per layar dihitung sekali saja, jadi salah setelah HP diputar.
- **Perbaikan:** pergeseran sekarang ikut menghitung jarak antarkartu, batas lebar layar disamakan dengan tampilan kartu, dan jumlah kartu dihitung ulang saat ukuran layar berubah.

### 4. Rating ulasan ditulis tetap "5.0" — **sudah diperbaiki**

- **Masalah:** angka "Rating 5.0" ditulis manual, padahal ada 1 ulasan bintang 4.
- **Perbaikan:** rating sekarang dihitung dari data ulasan. Hasilnya tetap 5,0 (4,98 dibulatkan), tapi akan ikut berubah kalau ada ulasan baru.

### 5. Layar muat lama bisa macet atau muncul tanpa perlu — **sudah diperbaiki**

Ini terjadi pada layar muat versi lama:

- **Ctrl+klik / klik tengah** (buka di tab baru): layar muat muncul di tab lama dan tidak hilang.
- **Link unduhan** (misalnya file): halaman tidak berpindah, jadi layar muat tidak pernah hilang.
- **Kirim form** (login, checkout, cek pesanan): layar muat tidak muncul sama sekali.

**Perbaikan:**

- Kasus di atas sekarang ditangani.
- Ada pengaman: layar muat hilang sendiri paling lama setelah 8 detik.

## Catatan kecil (bukan bug, bisa jadi perbaikan berikutnya)

- **Jam operasional** "08.00–22.00" ditulis langsung di footer dan hero, belum bisa diatur dari Pengaturan Toko.
- **Link Google Maps toko** ditulis langsung di 3 tempat (hero, ulasan, footer), belum dari Pengaturan Toko.
- **Data ulasan** (`google_maps_reviews_scraped.json`): ulasan dari Nanaaa dan Riska Amaluna kalimat awalnya sama persis. Mungkin memang ditulis begitu di Google, tapi sebaiknya dicek.
- **Pengeluaran / kas (PR #4)** tidak ikut diuji di branch ini. PR #4 punya test sendiri: 42 lulus.

## Yang tidak bisa diuji otomatis

- Pengiriman nota ke WhatsApp hanya diuji sampai link `wa.me` terbentuk. Pengiriman sebenarnya terjadi di HP.
- Kamera HP untuk unggah KTP lewat QR.
- Cetak nota ke printer fisik.
