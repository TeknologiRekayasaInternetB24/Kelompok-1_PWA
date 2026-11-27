# Barang, paket & kategori

Menu: **Inventaris & Toko**. Untuk admin dan owner.

## Alat & Barang

| Isian | Keterangan |
|---|---|
| Kategori | Wajib |
| Nama barang | Dipakai juga untuk alamat halaman (slug) |
| Tipe | **Sewa** atau **Jual** |
| Tarif / harga | Sewa: tarif **per hari**. Jual: harga satuan. |
| Total stok fisik | Jumlah unit yang dimiliki toko |
| URL foto | Link gambar HTTPS dari luar (Unsplash, Cloudinary, dan sejenisnya) |
| Aktif | Kalau dimatikan, barang hilang dari katalog dan dibuang dari keranjang pelanggan |
| Deskripsi | Tampil di halaman detail |

**Stok total untuk barang sewa** adalah jumlah fisik, bukan sisa. Sistem menghitung sendiri berapa yang tersedia per tanggal, jadi stok sewa **tidak perlu diubah** saat alat sedang disewa. Ubah hanya kalau ada unit baru atau unit yang dibuang.

Stok total berubah otomatis dalam dua kasus:

- barang **jual** dipesan, lalu kembali kalau pesanan batal;
- barang **sewa** dilaporkan **hilang** saat pengembalian.

Menghapus barang tidak merusak riwayat pesanan, karena nama dan harga sudah disalin ke setiap pesanan saat dibuat.

## Paket Bundle

Gabungan beberapa alat **sewa** dengan satu tarif per hari.

1. Isi nama, tarif paket per hari, foto, dan deskripsi.
2. Di **Daftar Alat dalam Paket**, tambahkan setiap alat beserta jumlahnya. Hanya alat sewa yang bisa dipilih.

Paket tidak punya stok sendiri. Stoknya dihitung dari alat di dalamnya; lihat [Katalog](katalog-dan-paket.md#paket-paket-paketslug).

## Kategori

Nama dan jenis (Persewaan / Penjualan). Dipakai untuk filter di katalog. Tabel menampilkan jumlah barang per kategori.

## Isi data awal

```bash
php artisan db:seed                                   # kategori, barang contoh, akun, voucher
php artisan db:seed --class=ScrapedProductsSeeder     # barang dari scraped_products.json
```

`db:seed` membutuhkan `SEED_DEFAULT_PASSWORD` di `.env`; lihat [README](../../README.md#instalasi).

## Letak kode

| Bagian | File |
|---|---|
| Panel | `app/Filament/Resources/ItemResource.php`, `BundleResource.php`, `CategoryResource.php` |
| Hitung stok | `app/Services/StockService.php` |
