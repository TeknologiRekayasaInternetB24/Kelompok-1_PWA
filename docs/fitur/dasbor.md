# Dasbor kasir & owner

Halaman pertama setelah login ke `/admin`. Isinya berbeda untuk admin dan owner.

## Yang dilihat admin dan owner

### Antrean kasir

Strip hijau gelap di paling atas, dengan empat angka. Setiap angka bisa diklik dan langsung membuka daftar pesanan yang sudah difilter.

| Angka | Isinya | Tindakan |
|---|---|---|
| **Cek pembayaran** | Pesanan Menunggu Verifikasi | Verifikasi Bayar |
| **Cek KTP** | KTP sudah diunggah, belum dicek | Cek KTP |
| **Siap diambil** | Sewa Dibooking + beli Dibayar | Serah Terima / Barang Diambil |
| **Harus kembali** | Sedang Disewa, batas kembali hari ini atau sudah lewat | Proses Kembali |

Angkanya diperbarui otomatis setiap 60 detik.

### Jadwal hari ini

Tabel sewa yang **diambil hari ini**, **kembali hari ini**, atau **terlambat**, lengkap dengan sisa tagihan. Kasir bisa melihat siapa yang perlu ditagih pelunasan saat datang.

### Pesanan terbaru

Daftar pesanan yang paling baru masuk.

## Khusus owner

| Bagian | Isi |
|---|---|
| **Keuangan bulan ini** | Pemasukan, pengeluaran, dan laba bersih dari tanggal 1 sampai hari ini, dibandingkan dengan periode yang sama bulan lalu |
| **Pemasukan & pesanan, 7 hari terakhir** | Grafik harian |
| **Pengunjung unik, 7 hari terakhir** | Grafik dari statistik kunjungan website |
| **Kunjungan terbaru** | Halaman yang dibuka, asal pengunjung, dan jenis perangkat |

**Pemasukan** dihitung dari pembayaran berstatus DP atau Lunas, termasuk pelunasan dan denda. Pembayaran yang masih menunggu verifikasi atau ditolak tidak dihitung.

## Tampilan

- Warna mengikuti `adzra-ui-ux-brief.md`: hijau hutan dan krem.
- Status tidak hanya dibedakan dengan warna: setiap status punya ikon dan teks, supaya tetap terbaca oleh pengguna buta warna.
- Bisa mode gelap (ikon di pojok kanan atas).
- Sidebar bisa dilipat di desktop.

## Letak kode

| Bagian | File |
|---|---|
| Halaman | `app/Filament/Pages/Dashboard.php` |
| Widget | `app/Filament/Widgets/` |
| Tema | `resources/css/filament/admin/theme.css`, `app/Providers/Filament/AdminPanelProvider.php` |
| Test | `tests/Feature/AdminPanelSmokeTest.php` |
