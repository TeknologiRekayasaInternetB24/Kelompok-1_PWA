# Beranda, katalog & paket

Halaman publik untuk melihat barang. Bisa dibuka tanpa login.

## Beranda (`/`)

Isinya, dari atas:

1. **Hero:** judul, subjudul, foto latar, dan dua tombol. Teksnya diatur owner di [Pengaturan toko](konten-dan-pengaturan.md#pengaturan-toko).
2. **Banner promo** yang aktif, urut menurut "Urutan Tampil". Diatur di [Banner promo](konten-dan-pengaturan.md#banner-promo).
3. **Barang populer:** 8 barang aktif.
4. **Ulasan Google:** dibaca dari `google_maps_reviews_scraped.json` di root proyek dan disimpan di cache selama 1 hari. Setelah file itu diganti, jalankan `php artisan cache:clear` supaya ulasan baru langsung tampil.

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
