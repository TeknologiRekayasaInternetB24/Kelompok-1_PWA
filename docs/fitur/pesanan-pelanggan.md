# Pesanan saya, unggah KTP & nota

Wajib login. Pelanggan hanya bisa melihat pesanannya sendiri. Membuka nomor pesanan orang lain menghasilkan 403.

## Pesanan saya (`/pesanan-saya`)

Daftar semua pesanan pelanggan, terbaru di atas, 10 per halaman.

## Detail pesanan (`/pesanan/{nomor}`)

Menampilkan status, barang, tanggal sewa, pembayaran, sisa tagihan, dan status KTP.

Arti status untuk pelanggan:

| Status | Artinya |
|---|---|
| Menunggu Verifikasi | Bukti bayar sedang dicek admin |
| Dibooking | Sewa sudah dikonfirmasi. Datang ke toko pada tanggal mulai. |
| Dibayar | Pembelian sudah dikonfirmasi. Barang bisa diambil. |
| Sedang Disewa | Alat sudah dibawa pelanggan |
| Selesai | Alat sudah kembali, atau barang beli sudah diambil |
| Ditolak | Bukti bayar tidak valid. Alasannya tampil di catatan. |
| Kedaluwarsa | Tidak diverifikasi sampai batas waktu |
| Dibatalkan | Dibatalkan admin, misalnya pelanggan tidak datang |

## Unggah KTP

Dipakai saat **mengambil alat sewa** di toko. Admin mencocokkan foto ini dengan KTP asli.

Tombol unggah hanya muncul kalau:

- pesanan berjenis **sewa**,
- statusnya **Dibooking**,
- KTP belum diunggah, atau sebelumnya ditolak admin.

Setelah admin memverifikasi KTP, pelanggan tidak bisa menggantinya lagi.

File: JPG atau PNG, maksimal 3 MB. File disimpan terenkripsi dan dihapus otomatis saat pesanan selesai. Lihat [KTP & data pribadi](ktp-dan-data-pribadi.md).

## Nota PDF (`/pesanan/{nomor}/nota`)

Nota pesanan bisa dibuka di browser lalu dicetak atau disimpan. Admin juga bisa mencetaknya dari panel (Aksi → Cetak Nota) atau mengirim tautannya ke WhatsApp pelanggan (Aksi → Kirim Nota ke WA; tautan bertanda tangan, bisa dibuka tanpa login, berlaku 30 hari).

Nota sewa terdiri dari 2 bagian (arsip toko dan arsip pelanggan); nota yang hanya berisi pembelian cukup 1 bagian. Lihat [Kelola pesanan → Nota](kelola-pesanan.md#nota).

## Letak kode

| Bagian | File |
|---|---|
| Halaman | `app/Http/Controllers/OrderController.php`, `resources/views/frontend/pesanan_saya.blade.php`, `detail_pesanan.blade.php` |
| Siapa boleh melihat / unggah KTP | `app/Policies/OrderPolicy.php` |
| Validasi file KTP | `app/Http/Requests/UploadKtpRequest.php` |
| Template nota | `resources/views/pdf/nota.blade.php`, `pdf/partials/nota-box.blade.php` |
| Tautan nota & WhatsApp | `app/Support/NotaLink.php` |
| Test | `tests/Feature/OrderFlowTest.php`, `RbacAccessTest.php` |
    x   