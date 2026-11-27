# Kelola pesanan (online & walk-in)

Menu: **Transaksi & Operasional → Kelola Pesanan**. Untuk admin dan owner.

## Alur status

Status **tidak bisa diubah bebas**. Setiap perubahan lewat tombol di menu **Aksi** pada baris pesanan. Tombol hanya muncul kalau langkah itu memang boleh dilakukan.

```
SEWA   Menunggu Verifikasi ─▶ Dibooking ─▶ Sedang Disewa ─▶ Selesai
BELI   Menunggu Verifikasi ─▶ Dibayar ─────────────────────▶ Selesai

Cabang:  Menunggu Verifikasi ─▶ Ditolak / Kedaluwarsa / Dibatalkan
         Dibooking, Dibayar   ─▶ Dibatalkan
```

Selesai, Ditolak, Kedaluwarsa, dan Dibatalkan adalah status akhir; setelah itu status tidak bisa diubah lagi.

## Tombol aksi

| Tombol | Muncul saat | Fungsinya |
|---|---|---|
| **Bukti Bayar** | Ada file bukti | Melihat bukti transfer atau QRIS |
| **Verifikasi Bayar** | Menunggu Verifikasi | **Setujui:** sewa → Dibooking, beli → Dibayar. **Tolak:** wajib isi alasan, status → Ditolak, stok dilepas. |
| **Cek KTP** | Sewa Dibooking, KTP sudah diunggah | Cocokkan foto dengan KTP asli. Pilih *Cocok* atau *Tidak cocok* (pelanggan diminta unggah ulang). |
| **Catat Pelunasan** | Dibooking / Sedang Disewa, masih ada sisa | Mencatat sisa DP yang dibayar di toko (tunai, transfer, atau QRIS) |
| **Serah Terima** | Sewa Dibooking | Dibooking → Sedang Disewa. **Ditolak sistem** kalau KTP belum terverifikasi atau masih ada sisa bayar. |
| **Barang Diambil** | Beli Dibayar | Dibayar → Selesai |
| **Proses Kembali** | Sedang Disewa | Lihat [Pengembalian & denda](pengembalian-dan-denda.md) |
| **Kembalikan & Hapus KTP** | KTP berstatus Ditahan | Melepas KTP setelah urusan barang hilang selesai |
| **Batalkan** | Menunggu Verifikasi / Dibooking / Dibayar | Wajib isi alasan (misalnya tidak datang). Stok barang jual dikembalikan. |
| **Nota PDF** | Selalu | Cetak nota |
| **Detail** | Selalu | Lihat data pesanan dan bukti bayar. Data utama tidak bisa diedit, hanya catatan. |

Kalau aksi ditolak, misalnya serah terima padahal belum lunas, alasannya tampil di notifikasi merah.

## Urutan kerja kasir saat pelanggan datang

1. Cari pesanan (kolom cari menerima nomor pesanan atau nama pelanggan).
2. Minta pelanggan unggah foto KTP dari HP-nya, lalu klik **Cek KTP**.
3. Kalau pelanggan bayar DP, klik **Catat Pelunasan**.
4. Klik **Serah Terima**, lalu cetak **Nota PDF**.

## Filter

Selain filter status dan jenis, ada tiga filter cepat yang juga dipakai tautan di [dasbor](dasbor.md):

- **KTP belum dicek**
- **Siap diambil**
- **Harus kembali hari ini / terlambat**

## Pesanan walk-in

Untuk pelanggan yang datang langsung tanpa pesan online. Klik **New** di halaman Kelola Pesanan.

1. Pilih pelanggan. Kalau belum punya akun, owner membuatkannya dulu di [Pengguna](pengguna-dan-hak-akses.md); email boleh kosong.
2. Pilih jenis (sewa/beli). Untuk sewa, isi tanggal mulai dan selesai.
3. Pilih status awal. Kalau sudah dibayar di tempat: **Dibooking** untuk sewa, **Dibayar** untuk beli.
4. Tambahkan barang. Nama dan harga terisi otomatis dari data barang.

Aturan yang dijaga sistem:

- Barang harus sesuai jenis pesanan; barang jual tidak bisa masuk pesanan sewa.
- Stok dicek untuk tanggal sewa yang dipilih.
- **Total dihitung server** dari barang × qty × jumlah hari, bukan dari angka yang diketik.
- Stok barang jual langsung dikurangi.

## Letak kode

| Bagian | File |
|---|---|
| Semua perubahan status | `app/Services/OrderWorkflow.php` |
| Aturan transisi | `app/Enums/OrderStatus.php` (`canTransitionTo`) |
| Tabel, form & tombol | `app/Filament/Resources/OrderResource.php` |
| Walk-in | `app/Filament/Resources/OrderResource/Pages/CreateOrder.php` |
| Test | `tests/Feature/OrderFlowTest.php`, `CheckoutLifecycleTest.php` |
