# Kelola pesanan (online & walk-in)

Menu: **Transaksi & Operasional → Kelola Pesanan** dan **Transaksi walk-in**. Untuk admin dan owner.

Daftar pesanan punya tab **Semua**, **Online**, dan **Walk-in**, karena alurnya berbeda (PRD §4.1 vs §4.4 skenario B).

## Alur status

Status **tidak bisa diubah bebas**. Setiap perubahan lewat tombol di menu **Aksi** pada baris pesanan. Tombol hanya muncul kalau langkah itu memang boleh dilakukan.

```
ONLINE   SEWA  Menunggu Verifikasi ─▶ Dibooking ─▶ Sedang Disewa ─▶ Selesai
         BELI  Menunggu Verifikasi ─▶ Dibayar ─────────────────────▶ Selesai

WALK-IN  SEWA  (bayar di kasir) ────▶ Dibooking ─▶ Sedang Disewa ─▶ Selesai
         BELI  (bayar di kasir) ─────────────────────────────────▶ Selesai

Cabang:  Menunggu Verifikasi ─▶ Ditolak / Kedaluwarsa / Dibatalkan
         Dibooking, Dibayar   ─▶ Dibatalkan
```

Walk-in tidak pernah melewati Menunggu Verifikasi: kasir menerima uangnya langsung, jadi pembayaran langsung tercatat Lunas atau DP.

Selesai, Ditolak, Kedaluwarsa, dan Dibatalkan adalah status akhir; setelah itu status tidak bisa diubah lagi.

## Tombol aksi

| Tombol | Muncul saat | Fungsinya |
|---|---|---|
| **Bukti Bayar** | Ada file bukti | Melihat bukti transfer atau QRIS |
| **Verifikasi Bayar** | Menunggu Verifikasi | **Setujui:** sewa → Dibooking, beli → Dibayar. **Tolak:** wajib isi alasan, status → Ditolak, stok dilepas. |
| **QR Unggah KTP** | Sewa Dibooking, KTP belum diverifikasi | Menampilkan QR (dan tautan untuk WhatsApp) supaya pelanggan mengunggah KTP dari HP tanpa login. Berlaku 30 menit. |
| **Cek KTP** | Sewa Dibooking, KTP sudah diunggah | Cocokkan foto dengan KTP asli. Pilih *Cocok* atau *Tidak cocok* (pelanggan diminta unggah ulang). |
| **Catat Pelunasan** | Dibooking / Sedang Disewa, masih ada sisa | Mencatat sisa DP yang dibayar di toko (tunai, transfer, atau QRIS) |
| **Serah Terima** | Hanya pesanan lama: sewa Dibooking yang sudah lunas dan KTP-nya cocok | Dibooking → Sedang Disewa. Pesanan baru tidak butuh tombol ini: statusnya berpindah sendiri saat **Cek KTP** atau **Catat Pelunasan** membuat syaratnya lengkap. |
| **Barang Diambil** | Beli Dibayar | Dibayar → Selesai |
| **Proses Kembali** | Sedang Disewa | Lihat [Pengembalian & denda](pengembalian-dan-denda.md) |
| **Kembalikan & Hapus KTP** | KTP berstatus Ditahan | Melepas KTP setelah urusan barang hilang selesai |
| **Batalkan** | Menunggu Verifikasi / Dibooking / Dibayar | Wajib isi alasan (misalnya tidak datang). Stok barang jual dikembalikan. |
| **Cetak Nota** | Selalu | Membuka nota PDF untuk dicetak di toko. Lihat [Nota](#nota). |
| **Kirim Nota ke WA** | Pelanggan punya nomor HP | Membuka WhatsApp ke nomor pelanggan dengan pesan berisi tautan nota |
| **Detail** | Selalu | Lihat data pesanan dan bukti bayar. Data utama tidak bisa diedit, hanya catatan. |

Kalau aksi ditolak, alasannya tampil di notifikasi merah.

## Pelanggan online datang mengambil (PRD §4.4 skenario A)

Buka tab **Online**, lalu:

1. Cari pesanan (kolom cari menerima nomor pesanan atau nama pelanggan).
2. Pelanggan unggah foto KTP dari halaman pesanannya. Kalau dia tidak bisa login, pakai **QR Unggah KTP**. Lalu klik **Cek KTP**.
3. Kalau pelanggan bayar DP, klik **Catat Pelunasan**.
4. Begitu KTP cocok dan pesanan lunas, status otomatis **Sedang Disewa**. Serahkan barang, lalu **Cetak Nota** atau **Kirim Nota ke WA**.

## Pelanggan walk-in (PRD §4.4 skenario B)

Klik **Transaksi walk-in** di sidebar (atau tombol yang sama di dasbor dan di Kelola Pesanan).

1. **Pelanggan:** cari nama atau nomor HP. Kalau belum terdaftar, klik **+** dan isi nama, nomor HP, dan alamat. Email dan password tidak perlu.
2. **Barang:** pilih barang dan jumlahnya. Tidak perlu memilih jenis transaksi: barang sewa dan barang jual boleh dicampur. Daftar barang dikelompokkan *Sewa* dan *Jual*, lengkap dengan harganya. Harga tidak bisa diubah.
3. **Tanggal sewa:** muncul kalau ada barang sewa. Tanggal mulai paling cepat hari ini; tanggal atau tahun yang sudah lewat ditolak.
4. **Pembayaran di kasir:** pilih bayar penuh atau DP 50% (DP hanya berlaku untuk barang sewa; barang jual selalu dibayar penuh), lalu metodenya: tunai, transfer, atau QRIS. Kolom **Diterima kasir sekarang** menunjukkan nominal yang harus diterima.
5. Klik **Simpan transaksi**. Notifikasinya punya tombol **Cetak nota** dan **Kirim nota ke WA**.

Hasilnya:

- **Barang sewa** jadi pesanan sewa berstatus **Dibooking** dengan pembayaran tercatat. Lanjutkan dari menu Aksi: **QR Unggah KTP** → **Cek KTP** → (**Catat Pelunasan** kalau DP). Setelah itu status otomatis **Sedang Disewa**.
- **Barang jual** jadi pesanan beli yang langsung **Selesai**, dan stoknya berkurang.
- **Campuran:** sistem membuat dua pesanan (sewa dan beli), karena alur keduanya berbeda: hanya barang sewa yang perlu KTP, serah terima, dan pengembalian. Keduanya diikat satu **nomor transaksi** (`ADZ-TX-…`) dan berbagi satu nota.

Aturan yang dijaga sistem:

- Stok dicek untuk tanggal sewa yang dipilih. Baris barang dikunci selama transaksi, supaya dua kasir tidak menjual stok yang sama.
- **Harga dan total dihitung server** dari data barang × qty × jumlah hari. Harga yang dikirim dari form diabaikan.
- Pesanan, barang, stok, dan pembayaran disimpan dalam satu transaksi database: kalau satu gagal (misalnya stok kurang), tidak ada yang tersimpan.
- Pembayaran walk-in ikut dihitung sebagai pemasukan di [dasbor](dasbor.md).

## Nota

| Isi transaksi | Bentuk nota |
|---|---|
| Ada barang sewa | 2 bagian pada satu lembar A4 (**Arsip toko** dan **Arsip pelanggan**), digunting di garis tengah. Bagian toko memuat status KTP; bagian pelanggan memuat pengingat membawa nota saat mengembalikan alat. |
| Hanya pembelian | 1 bagian (**Nota pembelian**), tanpa garis gunting |

Transaksi campuran mencetak keduanya dalam satu nota dengan nomor transaksi, rincian sewa dan pembelian terpisah, dan total gabungan.

Nota bisa diberikan dua cara:

- **Cetak di toko:** Aksi → **Cetak Nota**, lalu cetak dari browser.
- **Kirim ke HP pelanggan:** Aksi → **Kirim Nota ke WA**. WhatsApp terbuka ke nomor pelanggan dengan pesan berisi tautan nota; kasir tinggal menekan Kirim. Tautannya bertanda tangan dan berlaku **30 hari**, jadi pelanggan walk-in tanpa akun bisa membukanya. Tautan yang diubah atau kedaluwarsa ditolak.

## Filter

Selain tab sumber dan filter status serta jenis, ada tiga filter cepat yang juga dipakai tautan di [dasbor](dasbor.md):

- **KTP belum dicek**
- **Siap diambil**
- **Harus kembali hari ini / terlambat**

## Letak kode

| Bagian | File |
|---|---|
| Semua perubahan status | `app/Services/OrderWorkflow.php` |
| Aturan transisi | `app/Enums/OrderStatus.php` (`canTransitionTo`) |
| Tabel, form & tombol | `app/Filament/Resources/OrderResource.php` |
| Walk-in | `app/Filament/Resources/OrderResource/Pages/CreateOrder.php` |
| Tab Online / Walk-in | `app/Filament/Resources/OrderResource/Pages/ListOrders.php` |
| Test | `tests/Feature/OrderFlowTest.php`, `WalkinFlowTest.php`, `CheckoutLifecycleTest.php` |
