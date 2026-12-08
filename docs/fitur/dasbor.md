# Dasbor kasir & owner

Halaman pertama setelah login ke `/admin`. Isinya berbeda untuk admin dan owner.

## Yang dilihat admin dan owner

### Antrean kasir

Tiga kolom di paling atas, satu per alur di PRD. Setiap baris berisi satu langkah, urut sesuai alurnya. Setiap baris bisa diklik dan membuka daftar pesanan di tab dan filter yang sama dengan hitungannya. Baris yang angkanya 0 tampil pudar; baris yang ada pekerjaannya diberi garis warna di kiri.

**Pesanan online** (dibayar lewat website, diambil di toko)

| Langkah | Warna | Isinya | Tindakan |
|---|---|---|---|
| 1. **Cek pembayaran** | Kuning | Pesanan Menunggu Verifikasi | Verifikasi Bayar |
| 2. **Cek KTP** | Biru | Sewa online, KTP sudah diunggah, belum dicek | Cek KTP |
| 3. **Menunggu diambil** | Hijau | Sewa Dibooking + beli Dibayar | Cek KTP / Catat Pelunasan (sewa), Barang Diambil (beli) |

**Walk-in** (datang langsung dan bayar di kasir)

| Langkah | Warna | Isinya | Tindakan |
|---|---|---|---|
| 1. **Cek KTP** | Biru | Sewa walk-in, KTP sudah diunggah, belum dicek. Keterangannya menyebut berapa yang belum unggah sama sekali. | QR Unggah KTP, lalu Cek KTP |
| 2. **Menunggu diambil** | Hijau | Sewa walk-in Dibooking (sudah dibayar) | Cek KTP, lalu status otomatis Sedang Disewa |

Di bawahnya ada tombol **Transaksi walk-in baru**. Walk-in tidak punya langkah "cek pembayaran" karena uangnya diterima langsung oleh kasir.

**Pengembalian** (online dan walk-in)

| Langkah | Warna | Isinya | Tindakan |
|---|---|---|---|
| **Harus kembali** | Merah | Sedang Disewa, batas kembali hari ini atau sudah lewat | Proses Kembali |

Angkanya diperbarui otomatis setiap 60 detik dan semuanya diambil dengan satu query.

"Cek pembayaran" menghitung semua pesanan Menunggu Verifikasi, tidak hanya yang online. Dengan alur baru, walk-in tidak pernah berstatus itu, tetapi walk-in lama yang terlanjur dibuat dengan status itu tetap terlihat dan bisa diselesaikan.

### Jadwal hari ini

Tabel sewa yang **diambil hari ini**, **kembali hari ini**, atau **terlambat**, lengkap dengan sumber (Online/Walk-in) dan sisa tagihan. Kasir bisa melihat siapa yang perlu ditagih pelunasan saat datang.

### Pesanan terbaru

Daftar pesanan yang paling baru masuk, dengan sumbernya.

## Khusus owner

| Bagian | Isi |
|---|---|
| **Keuangan bulan ini** | Pemasukan, pengeluaran, dan laba bersih dari tanggal 1 sampai hari ini, dibandingkan dengan periode yang sama bulan lalu. Grafik kecil di setiap kartu menunjukkan akumulasi per hari sejak tanggal 1. |
| **Pemasukan & pesanan, 7 hari terakhir** | Grafik harian |
| **Pengunjung unik, 7 hari terakhir** | Grafik dari statistik kunjungan website |
| **Kunjungan terbaru** | Halaman yang dibuka, asal pengunjung, dan jenis perangkat |

**Pemasukan** dihitung dari pembayaran berstatus DP atau Lunas, termasuk pelunasan, denda, dan pembayaran walk-in. Pembayaran yang masih menunggu verifikasi atau ditolak tidak dihitung.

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
| Test | `tests/Feature/DashboardWidgetsTest.php`, `AdminPanelSmokeTest.php` |
