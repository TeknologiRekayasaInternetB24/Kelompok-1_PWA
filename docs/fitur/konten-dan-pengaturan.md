# Banner promo & pengaturan toko

## Banner promo

Menu: **Inventaris & Toko → Banner Promo & Iklan**. Untuk admin dan owner.

Banner tampil di beranda.

| Isian | Keterangan |
|---|---|
| Judul, sub-judul, label badge | Teks di banner |
| Gambar banner | **JPG, PNG, atau WebP, maksimal 2 MB.** SVG sengaja ditolak, karena file SVG bisa berisi script. |
| Teks & link tombol | Link harus diawali `/` (halaman di situs ini, misalnya `/paket`) atau `https://` |
| Urutan tampil | 0 tampil paling awal |
| Aktif | Matikan untuk menyembunyikan banner tanpa menghapusnya |

Gambar disimpan di `storage/app/public/promotions`. Di server baru, jalankan `php artisan storage:link` sekali agar gambar bisa tampil.

## Pengaturan toko

Menu: **Pengaturan Sistem → Konfigurasi Toko & Hero**. **Khusus owner.**

| Bagian | Isian | Dipakai di |
|---|---|---|
| **Hero beranda** | Badge, judul, subjudul, URL foto latar, teks dan link dua tombol | Bagian atas beranda |
| **Identitas toko** | Nama, nomor WhatsApp admin, telepon, alamat | Footer dan tombol WhatsApp setelah checkout |
| **Sosial media** | Link Instagram, TikTok, Facebook (harus `https://`) | Kolom "Ikuti Kami" di footer. Yang kosong tidak tampil; WhatsApp dan Google Maps selalu tampil. |
| | **Batas kedaluwarsa booking** (jam, bawaan 6) | Batas waktu verifikasi pembayaran |
| **Rekening & pembayaran** | Info rekening bank, URL gambar QRIS | Halaman checkout |
| **S&K & keamanan** | Teks syarat & ketentuan sewa | Popup persetujuan di keranjang sebelum checkout sewa |
| | Daftar domain foto barang yang dipercaya | **Belum dipakai.** Nilainya tersimpan, tapi link foto barang belum diperiksa terhadap daftar ini (lihat `dokumentasi.md` §11.4). |

**Format nomor WhatsApp:** kode negara tanpa `+` dan tanpa spasi, misalnya `6281234567890`. Nomor yang salah membuat pesan WhatsApp pelanggan setelah checkout tidak sampai.

**Link tombol hero** mengikuti aturan yang sama dengan link banner: diawali `/` atau `https://`. Link seperti `javascript:…` atau `//situs-lain.com` ditolak.

## Letak kode

| Bagian | File |
|---|---|
| Banner | `app/Filament/Resources/PromotionResource.php` |
| Pengaturan | `app/Filament/Pages/ManageSettings.php`, `app/Models/Setting.php` |
| Aturan link | `app/Rules/SafeLink.php` |
| Test | `tests/Feature/SecurityHardeningTest.php` |
