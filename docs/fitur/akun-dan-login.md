# Akun: daftar, masuk, keluar

Pelanggan wajib punya akun untuk memesan. Melihat katalog dan [cek pesanan](cek-pesanan-publik.md) bisa tanpa login.

## Daftar (`/register`)

Isian yang diminta:

| Kolom | Aturan |
|---|---|
| Nama lengkap | Minimal 3 huruf |
| Nomor WhatsApp | Kode negara (+62, +60, +65, +61, +1) lalu 9–13 digit. Angka 0 di depan dibuang otomatis, jadi `0812…` disimpan sebagai `+62812…`. Satu nomor hanya untuk satu akun. |
| Email | Unik, disimpan dalam huruf kecil |
| Alamat | 10–500 karakter |
| Password | Minimal 8 karakter, ada huruf besar, huruf kecil, angka, dan simbol |

Akun baru selalu berperan **pelanggan** dan langsung aktif. Peran tidak bisa dipilih dari form, supaya orang tidak bisa mendaftar sebagai admin.

Nomor WhatsApp ini nanti dipakai untuk [cek pesanan](cek-pesanan-publik.md) (4 digit terakhir), jadi pastikan benar.

## Masuk (`/login`)

- Setelah login, **pelanggan** diarahkan ke beranda dan **owner/admin** ke panel `/admin`.
- Ini satu-satunya halaman login. Halaman `/admin/login` tidak ada lagi; membuka `/admin` tanpa login langsung diarahkan ke `/login`.
- Keranjang yang tersimpan dari sesi sebelumnya dipulihkan dan digabung dengan keranjang saat ini.
- Akun yang dinonaktifkan owner tidak bisa login.

**Batas percobaan:** 5 kali salah untuk email + IP yang sama, lalu harus menunggu 1 menit. Ada juga batas 10 percobaan per menit per IP.

## Keluar

Setelah keluar, semua pengguna (pelanggan, admin, dan owner) diarahkan ke halaman `/login`. Ini berlaku untuk tombol keluar di situs maupun di panel admin.

Keranjang disimpan ke database sebelum sesi ditutup, jadi isinya muncul lagi saat login berikutnya.

## Akun dinonaktifkan saat sedang login

Kalau owner mematikan akun (Pelanggan & Staf → Status Akun Aktif), orang itu **langsung keluar pada klik berikutnya**, termasuk yang login dengan "ingat saya". Mereka melihat pesan "Akun Anda dinonaktifkan. Hubungi admin toko."

## Letak kode

| Bagian | File |
|---|---|
| Form & validasi | `app/Http/Requests/RegisterRequest.php`, `LoginRequest.php` |
| Proses | `app/Http/Controllers/Auth/RegisterController.php`, `LoginController.php` |
| Arah setelah logout panel | `app/Http/Responses/LogoutResponse.php` |
| Logout paksa akun nonaktif | `app/Http/Middleware/LogoutInactiveUser.php` |
| Test | `tests/Feature/RegistrationAndAuthTest.php`, `SecurityHardeningTest.php`, `LogoutRedirectTest.php` |
