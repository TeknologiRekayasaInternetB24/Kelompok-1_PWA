# Beranda, katalog & paket

Halaman publik untuk melihat barang. Bisa dibuka tanpa login.

## Beranda (`/`)

Isinya, dari atas:

1. **Hero:** judul, subjudul, foto latar, dan dua tombol. Teksnya diatur owner di [Pengaturan toko](konten-dan-pengaturan.md#pengaturan-toko).
   - Suasana malam di perkemahan: foto digelapkan di sisi teks, cahaya api unggun yang berkedip pelan, dan siluet hutan pinus di bawah.
   - Di bawah tombol ada info jam buka, link lokasi toko, dan "Pesan online, ambil di toko".
   - Foto bawaan: dari dalam tenda menghadap hutan. Toko yang masih memakai foto bawaan lama (pegunungan) otomatis diganti oleh migrasi `2025_01_01_000090`. Foto pilihan owner tidak disentuh.
2. **Banner promo** yang aktif, urut menurut "Urutan Tampil". Diatur di [Banner promo](konten-dan-pengaturan.md#banner-promo).
3. **Barang populer:** 8 barang aktif.
4. **Ulasan Google:** carousel yang **bergeser sendiri tiap 5 detik**. Tidak ada tombol play/pause untuk pelanggan. Berhenti sementara saat kursor, fokus keyboard, atau jari ada di carousel, dan saat tab browser tidak terlihat. Di HP bisa di-swipe kiri/kanan (kartu mengikuti jari; geseran di bawah 50 px dan gulir vertikal diabaikan). Pengguna yang memilih "kurangi animasi" di perangkatnya melihat carousel diam. Ulasan dibaca dari `google_maps_reviews_scraped.json` di root proyek dan disimpan di cache selama 1 hari. Setelah file itu diganti, jalankan `php artisan cache:clear` supaya ulasan baru langsung tampil.

## Layar muat (semua halaman)

- Saat pindah halaman (klik link atau kirim form), layar muat bergambar tenda langsung muncul.
- Saat halaman dibuka, layar muat hanya muncul kalau pemuatan lebih dari 0,25 detik, jadi halaman yang cepat tidak berkedip.
- Tidak muncul untuk link yang dibuka di tab baru (Ctrl+klik), link unduhan, dan link ke bagian lain di halaman yang sama.
- Pengaman: hilang sendiri paling lama setelah 8 detik.

Kode: `resources/views/partials/loading_skeleton.blade.php` dan bagian "Layar muat" di `resources/js/app.js`.

## Katalog (`/katalog`)

Daftar barang aktif, 12 per halaman.

| Filter | Cara kerja |
|---|---|
| Cari (`q`) | Mencocokkan nama, deskripsi, dan nama kategori. Kalimat dipecah per kata (maksimal 5 kata), jadi "tenda dome 4" tetap menemukan "Tenda Dome Kapasitas 4". |
| Jenis | Sewa, Jual, atau keduanya |
| Kategori | Bisa pilih lebih dari satu |
| Tanggal sewa | Stok yang tampil adalah stok **tersedia** pada rentang tanggal itu |

**Stok per tanggal:**
`tersedia = stok total − jumlah yang sedang dipesan pada tanggal yang beririsan`.

Yang dihitung "sedang dipesan" adalah pesanan sewa berstatus Menunggu Verifikasi, Dibooking, atau Sedang Disewa, termasuk alat yang ikut di dalam paket. Barang jual tidak punya tanggal, jadi stoknya langsung stok total.

Tanggal yang tidak valid tidak menyebabkan error. Tanggal mulai di masa lalu diganti hari ini, dan tanggal selesai yang tidak lebih besar dari tanggal mulai diganti tanggal mulai + 1 hari.

## Detail barang (`/katalog/item/{slug}`)

Foto, deskripsi, harga (per hari untuk sewa), dan tombol tambah ke keranjang. Barang yang dinonaktifkan admin menampilkan 404.

## Paket (`/paket`, `/paket/{slug}`)

Paket adalah gabungan beberapa alat sewa dengan satu tarif per hari, misalnya "Paket Keluarga" = 1 tenda + 4 sleeping bag + 1 kompor.

**Stok paket** = berapa paket utuh yang bisa dibentuk dari alat yang tersedia. Contoh: paket butuh 4 sleeping bag dan sleeping bag tersedia 9, maka stok paket maksimal 2. Kalau salah satu alat di dalamnya nonaktif, stok paket jadi 0.

## Letak kode

| Bagian | File |
|---|---|
| Halaman | `app/Http/Controllers/CatalogController.php`, `resources/views/frontend/` |
| Hitung stok | `app/Services/StockService.php` |
| Rentang tanggal | `app/Support/RentalPeriod.php` |
| Test | `tests/Feature/SearchCatalogFuzzyTest.php` |
