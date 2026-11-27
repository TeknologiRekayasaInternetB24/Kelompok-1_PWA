# Cek pesanan tanpa login

Halaman: `/cek-pesanan`. Untuk pelanggan yang ingin melihat status pesanannya tanpa login, misalnya dari HP orang lain.

## Cara pakai

Isi tiga hal:

1. **Nomor pesanan**, misalnya `ADZ-RT-AB12CD34`. Huruf kecil otomatis dijadikan huruf besar.
2. **4 digit terakhir nomor HP** yang dipakai saat mendaftar.
3. **Jawaban penjumlahan** sederhana, misalnya "7 + 4 = ?", untuk membedakan manusia dari bot.

Kalau ketiganya cocok, status pesanan tampil.

## Perlindungan

Nomor pesanan saja tidak cukup, karena bisa terbaca di nota atau tangkapan layar. Lapisan pengamannya:

- **Soal penjumlahan diganti setiap percobaan,** jadi jawaban lama tidak bisa dipakai ulang.
- **Pesan gagal yang sama** untuk "nomor tidak ada" dan "4 digit salah", supaya orang tidak bisa menebak nomor pesanan mana yang ada.
- **Batas percobaan:** 10 per menit per IP, dan **10 per jam per nomor pesanan**. Batas kedua mencegah orang menebak 4 digit HP (10.000 kemungkinan) dengan berganti-ganti IP.

## Letak kode

| Bagian | File |
|---|---|
| Halaman & pengecekan | `app/Http/Controllers/OrderTrackingController.php` |
| Validasi | `app/Http/Requests/TrackOrderRequest.php` |
| Batas percobaan | `app/Providers/AppServiceProvider.php` (`order-tracking`) |
| Test | `tests/Feature/OrderTrackingSecurityTest.php` |
