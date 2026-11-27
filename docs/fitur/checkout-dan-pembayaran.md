# Checkout & pembayaran

Halaman: `/checkout`. Wajib login.

## Langkah pelanggan

1. Di halaman keranjang, pilih yang mau dibayar: **sewa** atau **beli**. Kalau keduanya terisi, checkout dilakukan dua kali dan menghasilkan dua pesanan. Keranjang yang belum dibayar tetap tersimpan.
2. **Khusus sewa:** popup **Syarat & Ketentuan** muncul dulu di halaman keranjang. Tombol lanjut baru aktif setelah teksnya digulir sampai bawah. Teksnya diatur owner di [Pengaturan toko](konten-dan-pengaturan.md#pengaturan-toko). Saat pesanan dibuat, waktu persetujuan dicatat di `terms_accepted_at`.
3. Pilih cara bayar:
   - **Sewa:** bayar penuh, atau **DP 50%** dengan sisa dibayar saat mengambil alat.
   - **Beli:** wajib bayar penuh.
4. Pilih metode: transfer bank atau QRIS. Nomor rekening dan gambar QRIS diambil dari pengaturan toko.
5. Unggah **bukti bayar**: JPG, PNG, atau PDF, maksimal 2 MB.
6. Setelah pesanan dibuat, pelanggan diarahkan ke **WhatsApp admin** dengan ringkasan pesanan yang sudah terisi.

## Apa yang terjadi di server

Semua langkah berikut berjalan dalam satu transaksi database. Kalau satu langkah gagal, semuanya dibatalkan dan file bukti bayar ikut dihapus.

1. Harga diambil ulang dari database, bukan dari keranjang.
2. Stok dicek ulang dengan baris barang dikunci. Kalau unit terakhir baru saja dipesan orang lain, muncul pesan "baru saja terbooking pelanggan lain".
3. Potongan promo dihitung ulang, dan pemakaian kode promo bertambah 1.
4. Pesanan dibuat dengan status **Menunggu Verifikasi** dan nomor:
   - `ADZ-RT-XXXXXXXX` untuk sewa
   - `ADZ-SL-XXXXXXXX` untuk beli
5. **Barang jual:** stok langsung dikurangi. Stok kembali kalau pesanan ditolak, kedaluwarsa, atau dibatalkan.
   **Barang sewa:** stok tidak dikurangi, tapi tanggalnya terkunci (lihat stok per tanggal di [Katalog](katalog-dan-paket.md#katalog-katalog)).
6. Bukti bayar disimpan di folder privat `storage/app/private/payments`. Hanya owner dan admin yang bisa membukanya.

## Batas waktu bayar

Pesanan punya batas waktu (`expires_at`), yaitu waktu checkout + **Batas Kedaluwarsa Booking** dari pengaturan toko (bawaan 6 jam). Kalau admin belum memverifikasi sampai batas itu, sistem otomatis mengubah statusnya menjadi **Kedaluwarsa** dan melepas stoknya. Lihat [Sistem](sistem.md#pesanan-kedaluwarsa-otomatis).

## Pesan WhatsApp

Isi pesan yang dikirim ke nomor WhatsApp toko:

```
*PESANAN BARU — ADZ-RT-AB12CD34*
Halo Admin, saya sudah memesan lewat website.

Nama: Budi
Jenis: Sewa
Tanggal: 1 Des 2026 – 3 Des 2026 (2 hari)

*Barang*
• Tenda Dome 4 Orang × 1

Subtotal: Rp150.000
Total: Rp150.000
*Dibayar: Rp75.000 (DP 50%, TRANSFER)*
Sisa saat pengambilan: Rp75.000

Bukti bayar sudah saya unggah. Mohon diverifikasi, terima kasih!
_Detail pesanan: https://…/pesanan/ADZ-RT-AB12CD34_
```

## Letak kode

| Bagian | File |
|---|---|
| Proses checkout & pesan WA | `app/Services/CheckoutService.php` |
| Validasi form | `app/Http/Requests/CheckoutRequest.php` |
| Halaman | `app/Http/Controllers/CheckoutController.php`, `resources/views/frontend/checkout.blade.php` |
| Test | `tests/Feature/CheckoutLifecycleTest.php`, `CheckoutProcessSubmissionTest.php`, `MixedCartCheckoutTest.php` |
