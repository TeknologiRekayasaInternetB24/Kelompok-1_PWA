# Dasbor kasir & owner

Halaman pertama setelah login ke `/admin`. Isinya berbeda untuk admin dan owner.

## Yang dilihat admin dan owner

### Antrean kasir

Empat kartu di paling atas. Setiap kartu bisa diklik dan langsung membuka daftar pesanan yang sudah difilter. Kartu yang angkanya 0 tampil pudar; kartu yang ada pekerjaannya diberi garis warna di atas dan ikon berwarna.

| Kartu | Warna | Isinya | Tindakan |
|---|---|---|---|
| **Cek pembayaran** | Kuning | Pesanan Menunggu Verifikasi | Verifikasi Bayar |
| **Cek KTP** | Biru | KTP sudah diunggah, belum dicek | Cek KTP |
| **Siap diambil** | Hijau | Sewa Dibooking + beli Dibayar | Serah Terima / Barang Diambil |
| **Harus kembali** | Merah | Sedang Disewa, batas kembali hari ini atau sudah lewat | Proses Kembali |

Angkanya diperbarui otomatis setiap 60 detik. Keempat angka diambil dengan satu query.

### Jadwal hari ini

Tabel sewa yang **diambil hari ini**, **kembali hari ini**, atau **terlambat**, lengkap dengan sisa tagihan. Kasir bisa melihat siapa yang perlu ditagih pelunasan saat datang.

### Pesanan terbaru

Daftar pesanan yang paling baru masuk.

## Khusus owner

| Bagian | Isi |
|---|---|
| **Keuangan bulan ini** | Pemasukan, pengeluaran, dan laba bersih dari tanggal 1 sampai hari ini, dibandingkan dengan periode yang sama bulan lalu. Grafik kecil di setiap kartu menunjukkan akumulasi per hari sejak tanggal 1. |
| **Pemasukan & pesanan, 7 hari terakhir** | Grafik harian |
| **Pengunjung unik, 7 hari terakhir** | Grafik dari statistik kunjungan website |
| **Kunjungan terbaru** | Halaman yang dibuka, asal pengunjung, dan jenis perangkat |

**Pemasukan** dihitung dari pembayaran berstatus DP atau Lunas, termasuk pelunasan dan denda. Pembayaran yang masih menunggu verifikasi atau ditolak tidak dihitung.

## Tampilan

- **Hijau Adzra** dipakai untuk sidebar, tombol utama, dan grafik pemasukan.
- **Teks, garis, dan latar** memakai abu-abu netral, supaya angka dan status menonjol.
- **Warna status:** kuning = menunggu tindakan, biru = info/terjadwal, hijau = berjalan/lunas, merah = terlambat/ditolak, abu-abu = selesai/berakhir.
- Status tidak hanya dibedakan dengan warna: setiap status punya ikon dan teks, supaya tetap terbaca oleh pengguna buta warna.
- Semua widget dimuat dalam satu request (tidak lazy), jadi dasbor tampil utuh sekaligus.
- Bisa mode gelap (ikon di pojok kanan atas).
- Sidebar bisa dilipat di desktop.

## Letak kode

| Bagian | File |
|---|---|
| Halaman | `app/Filament/Pages/Dashboard.php` |
| Widget | `app/Filament/Widgets/` |
| Tema | `resources/css/filament/admin/theme.css`, `app/Providers/Filament/AdminPanelProvider.php` |
| Test | `tests/Feature/AdminPanelSmokeTest.php` |
