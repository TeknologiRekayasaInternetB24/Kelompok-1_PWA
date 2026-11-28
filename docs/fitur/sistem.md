# Otomatisasi, statistik & keamanan

Fitur yang berjalan di belakang layar, tanpa tombol.

## Pesanan kedaluwarsa otomatis

Perintah `php artisan orders:expire` mencari pesanan **Menunggu Verifikasi** yang sudah melewati batas waktunya, lalu:

- mengubah statusnya menjadi **Kedaluwarsa**,
- melepas stok (barang jual dikembalikan, tanggal sewa dibebaskan),
- menghapus file KTP kalau ada.

Perintah ini dijadwalkan **setiap 5 menit**. Supaya jadwal berjalan, server perlu satu cron:

```cron
* * * * * php /path/ke/proyek/artisan schedule:run >> /dev/null 2>&1
```

Di komputer lokal, jalankan `php artisan schedule:work` di terminal terpisah.

Tanpa cron, pesanan yang tidak dibayar akan **terus mengunci stok**.

Batas waktunya diatur di [Pengaturan toko](konten-dan-pengaturan.md#pengaturan-toko) (Batas Kedaluwarsa Booking).

## Zona waktu

Aplikasi berjalan di **WIB** (`APP_TIMEZONE=Asia/Jakarta`). "Hari ini" berganti tepat pukul 00.00 WIB, jadi tanggal sewa yang sudah lewat selalu ditolak, termasuk lewat tengah malam.

Instalasi lama yang dulu memakai UTC:

1. Ubah `.env` menjadi `APP_TIMEZONE=Asia/Jakarta`.
2. Jalankan `php artisan config:clear`, lalu `php artisan migrate`.

Migrasi `2025_01_01_000100` menggeser waktu yang ditulis sistem (dibuat, diverifikasi, kedaluwarsa) +7 jam. Jam mulai/berakhir kode promo dan kolom tanggal tidak digeser, karena sejak awal diisi dalam WIB. Migrasi ini menolak berjalan kalau `.env` masih UTC.

## Statistik kunjungan

Setiap halaman website yang dibuka tercatat **sekali per pengunjung per hari**, untuk grafik di [dasbor owner](dasbor.md#khusus-owner).

Yang dicatat: halaman, situs asal (referrer), jenis perangkat (Mobile/Tablet/Desktop), dan `utm_source` kalau ada.

Privasi:

- **IP tidak disimpan.** Pengunjung dikenali lewat kode acak dari IP + browser + tanggal, yang berganti setiap hari.
- Pengunjung yang **menolak cookie** di banner persetujuan tidak dicatat.
- Panel admin, request AJAX, dan file privat tidak dicatat.

Pencatatan dilakukan setelah halaman terkirim ke pengunjung, jadi tidak memperlambat website.

## Keamanan

| Perlindungan | Penjelasan |
|---|---|
| Header keamanan | Mencegah website ditampilkan di dalam iframe situs lain, menebak tipe file, dan membocorkan URL lengkap ke situs lain. Di HTTPS, browser dipaksa selalu memakai HTTPS (HSTS). |
| Batas percobaan | Login, daftar, keranjang, checkout, unggah KTP, dan cek pesanan punya batas per menit |
| Akun nonaktif | Langsung keluar pada klik berikutnya |
| Link dari panel | Hanya `/…` atau `https://…` |
| Upload | Bukti bayar: JPG/PNG/PDF maksimal 2 MB. KTP: JPG/PNG maksimal 3 MB. Banner: JPG/PNG/WebP maksimal 2 MB. |
| Harga & stok | Selalu dihitung ulang di server, tidak pernah dipercaya dari browser |
| SQL injection | Semua query memakai Eloquent/binding `?`. Pencarian katalog meng-escape `%` dan `_`. Diuji oleh `InputFuzzTest`. |
| Input berbentuk array | Middleware `RejectArrayInput` membuang nilai array dari isian teks situs (mis. `?q[]=x`), supaya tidak memicu error 500. Hanya filter `types[]` dan `categories[]` yang boleh berupa daftar. |
| File privat | Peran dicek sebelum data dicari, jadi bukan-staf selalu mendapat 403 dan tidak bisa menebak ID file KTP/bukti bayar. |
| Data pribadi | Lihat [KTP & data pribadi](ktp-dan-data-pribadi.md) |

Yang **belum** ada: Content-Security-Policy (CSP). Rencananya ada di `dokumentasi.md` §11.2.

## Tampilan website

- **Mode gelap:** mengikuti pengaturan perangkat, atau dipilih manual (terang / gelap / sistem). Pilihan disimpan di browser.
- **Banner cookie:** pilihan terima/tolak disimpan 1 tahun (terima) atau 30 hari (tolak).

## Letak kode

| Bagian | File |
|---|---|
| Kedaluwarsa | `app/Console/Commands/ExpireOrders.php`, `routes/console.php` |
| Statistik | `app/Http/Middleware/TrackSiteVisit.php` |
| Header keamanan | `app/Http/Middleware/SecurityHeaders.php` |
| Penyaring input array | `app/Http/Middleware/RejectArrayInput.php`, `bootstrap/app.php` |
| Uji input jahat | `tests/Feature/InputFuzzTest.php` |
| Batas percobaan | `routes/web.php`, `app/Providers/AppServiceProvider.php` |
| Mode gelap, cookie, notifikasi | `resources/js/app.js` |
