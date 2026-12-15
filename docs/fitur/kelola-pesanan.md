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

## Cara kerja: sewa otomatis jadi Sedang Disewa

Barang sewa boleh keluar kalau dua syarat terpenuhi: **KTP sudah dicek cocok** dan **pesanan sudah lunas** (PRD §14 no.4). Kasir tidak perlu menekan tombol apa pun untuk memindahkan status. Begitu syarat terakhir terpenuhi, sistem langsung memindahkan pesanan dari **Dibooking** ke **Sedang Disewa**.

### Di mana logikanya

Semuanya ada di `app/Services/OrderWorkflow.php`:

| Method | Peran |
|---|---|
| `startRentalIfReady()` (private) | Inti logikanya. Memeriksa empat syarat, lalu memanggil `transition()` ke Sedang Disewa. Kalau ada syarat yang belum terpenuhi, method ini tidak melakukan apa-apa (bukan error). |
| `verifyKtp()` | Dipanggil tombol **Cek KTP → Cocok**. Menandai KTP Terverifikasi, lalu memanggil `startRentalIfReady()`. |
| `recordSettlement()` | Dipanggil tombol **Catat Pelunasan**. Mencatat pembayaran sisa, lalu memanggil `startRentalIfReady()`. |
| `handover()` | Jalur manual lama (tombol **Serah Terima**). Syaratnya sama, tapi kalau syarat belum lengkap method ini melempar error. Hanya dipakai untuk pesanan lama yang tertinggal di Dibooking. |
| `transition()` | Satu-satunya tempat status pesanan diubah: mengunci baris, mengecek aturan di `OrderStatus::canTransitionTo()`, menulis status, dan mencatat log `order.status_changed`. |

Sisa bayar dihitung oleh `Order::getRemainingPaymentAttribute()` di `app/Models/Order.php`, yaitu `total` dikurangi pembayaran yang sudah terverifikasi (tanpa denda).

### Syarat yang dicek `startRentalIfReady()`

1. `type` pesanan adalah `rental` (pembelian tidak lewat jalur ini).
2. Status sekarang **Dibooking**.
3. KTP pesanan berstatus **Terverifikasi**.
4. `remaining_payment` sama dengan 0.

### Alurnya

Urutan Cek KTP dan Catat Pelunasan boleh terbalik. Status berpindah di langkah yang melengkapi syarat terakhir:

```
Lunas di depan (bayar penuh / walk-in bayar penuh)
  Cek KTP → Cocok ──► verifyKtp() ──► startRentalIfReady() ──► Sedang Disewa

Bayar DP, KTP dicek dulu
  Cek KTP → Cocok ──► verifyKtp() ──► startRentalIfReady() ──► (belum lunas, tetap Dibooking)
  Catat Pelunasan ──► recordSettlement() ──► startRentalIfReady() ──► Sedang Disewa

Bayar DP, pelunasan dulu
  Catat Pelunasan ──► recordSettlement() ──► startRentalIfReady() ──► (KTP belum cocok, tetap Dibooking)
  Cek KTP → Cocok ──► verifyKtp() ──► startRentalIfReady() ──► Sedang Disewa

KTP tidak cocok
  Cek KTP → Tidak cocok ──► rejectKtp() ──► tetap Dibooking, pelanggan unggah ulang
```

### Hal yang dijaga

- **Satu transaksi database.** Pencatatan KTP atau pelunasan dan perpindahan status ada di dalam `DB::transaction` yang sama. Kalau perpindahan status gagal, catatan KTP atau pelunasannya ikut dibatalkan, sehingga data tidak setengah jadi.
- **Tidak bisa dobel.** `transition()` membaca ulang status dari database dan hanya mengubahnya kalau status di database masih Dibooking. Kalau dua kasir menekan tombol bersamaan, yang kedua mendapat pesan "Status pesanan baru saja diubah orang lain".
- **Relasi dimuat ulang.** `recordSettlement()` memanggil `unsetRelation('payments')` sebelum cek syarat, supaya sisa bayar dihitung dari pembayaran yang baru saja dicatat.
- **Pesan ke kasir.** `checkKtpAction()` dan `settlementAction()` di `app/Filament/Resources/OrderResource.php` membaca status setelah aksi. Kalau sudah Sedang Disewa, kasir mendapat pesan "barang boleh diserahkan". Kalau belum, pesannya menyebut syarat yang masih kurang (sisa bayar atau cek KTP).
- **Tombol Serah Terima disembunyikan** kecuali pesanan Dibooking yang KTP-nya cocok dan sudah lunas. Kondisi itu hanya terjadi pada pesanan yang dibuat sebelum fitur ini ada.

### Test

| Test | Yang dibuktikan |
|---|---|
| `OrderFlowTest::test_full_rental_flow_from_booking_to_return` | DP: KTP cocok tapi belum lunas tetap Dibooking. Setelah pelunasan, otomatis Sedang Disewa. |
| `OrderFlowTest::test_lost_item_reduces_stock_and_holds_ktp_and_late_fine_is_automatic` | Bayar penuh: KTP cocok langsung Sedang Disewa |
| `OrderFlowTest::test_rejected_ktp_keeps_order_booked` | KTP ditolak, pesanan tetap Dibooking |
| `WalkinFlowTest::test_customer_uploads_ktp_from_qr_link_without_logging_in` | Walk-in lunas: KTP dari QR dicek cocok, langsung Sedang Disewa |
| `WalkinFlowTest::test_walkin_dp_must_be_settled_before_handover` | Walk-in DP: belum boleh keluar sebelum lunas |

## Letak kode

| Bagian | File |
|---|---|
| Semua perubahan status | `app/Services/OrderWorkflow.php` |
| Aturan transisi | `app/Enums/OrderStatus.php` (`canTransitionTo`) |
| Tabel, form & tombol | `app/Filament/Resources/OrderResource.php` |
| Walk-in | `app/Filament/Resources/OrderResource/Pages/CreateOrder.php` |
| Tab Online / Walk-in | `app/Filament/Resources/OrderResource/Pages/ListOrders.php` |
| Test | `tests/Feature/OrderFlowTest.php`, `WalkinFlowTest.php`, `CheckoutLifecycleTest.php` |
