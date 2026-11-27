# Keranjang & kode promo

Wajib login. Halaman: `/cart`.

## Dua keranjang terpisah

Keranjang dibagi dua, karena satu pesanan hanya boleh satu jenis:

| | Keranjang sewa | Keranjang beli |
|---|---|---|
| Isi | Alat sewa dan paket | Barang jual |
| Tanggal | **Satu rentang tanggal untuk semua isi** | Tidak ada |
| Harga baris | harga/hari × qty × jumlah hari | harga × qty |

Kalau keranjang sewa sudah berisi barang untuk 1–3 Des, lalu pelanggan menambah barang untuk 5–7 Des, sistem menolak dengan pesan. Pelanggan perlu checkout atau mengosongkan keranjang sewa dulu.

Menambah barang jual yang sama dua kali akan menjumlahkan qty-nya.

## Cek stok

- **Saat menambah:** stok dicek untuk tanggal yang dipilih. Kalau kurang, muncul pesan "tersedia: N".
- **Saat membuka keranjang atau checkout:** nama dan harga disamakan dengan database. Barang yang sudah dinonaktifkan dibuang dari keranjang.
- **Saat checkout:** stok dicek sekali lagi dengan penguncian database, supaya dua orang tidak bisa memesan unit terakhir yang sama. Lihat [Checkout](checkout-dan-pembayaran.md).

Harga di keranjang hanya untuk tampilan. Harga yang dibayar selalu dihitung ulang dari database.

## Keranjang tersimpan

Keranjang disimpan di sesi dan disalin ke tabel `carts`. Isinya tetap ada setelah logout atau ganti perangkat.

## Kode promo

Pelanggan memasukkan kode di halaman keranjang. Kode berlaku kalau:

- aktif,
- berada dalam masa berlaku (mulai–sampai),
- kuotanya belum habis,
- subtotal mencapai minimal belanja.

Potongannya **dihitung ulang setiap kali keranjang berubah**. Kalau pelanggan menghapus barang sampai subtotal di bawah minimal belanja, promo otomatis lepas.

Jenis potongan:

- **Rupiah tetap**, misalnya Rp20.000.
- **Persen**, misalnya 10%, boleh diberi batas maksimal potongan.

Potongan tidak pernah melebihi subtotal. Kode promo dibuat owner di [Kode voucher](kode-voucher.md).

## Batas permintaan

Tambah dan hapus barang: 30 kali per menit. Kosongkan keranjang: 10 kali per menit. Pasang atau lepas promo: 15 kali per menit.

## Letak kode

| Bagian | File |
|---|---|
| Logika keranjang & promo | `app/Services/CartService.php` |
| Perhitungan potongan | `app/Models/PromoCode.php` (`discountFor`) |
| Halaman | `app/Http/Controllers/CartController.php`, `resources/views/frontend/cart.blade.php` |
| Tombol tambah (AJAX + notifikasi) | `resources/js/app.js` (`submitAddToCart`, `showToast`) |
| Test | `tests/Feature/CartAndPromoTest.php`, `MixedCartCheckoutTest.php` |
