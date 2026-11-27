# Pengeluaran toko

Menu: **Keuangan & Laporan → Pengeluaran Toko**.

Mencatat uang keluar: listrik, laundry tenda, pembelian alat, gaji, dan lainnya. Angkanya dipakai di **Keuangan bulan ini** pada [dasbor owner](dasbor.md#khusus-owner).

## Isian

| Isian | Keterangan |
|---|---|
| Tanggal | Terisi hari ini |
| Kategori | Operasional, Perawatan Alat, Pembelian Aset, Gaji Staf, Lainnya |
| Nominal | Minimal Rp1 |
| Keterangan | Rincian, misalnya "Laundry 3 tenda dome" |

Kolom **Diinput Oleh** tercatat otomatis.

## Hak akses

Admin merangkap kasir, jadi admin boleh mencatat pengeluaran kecil di toko.

| Aksi | Owner | Admin |
|---|---|---|
| Melihat semua pengeluaran | ✅ | ✅ |
| Mencatat pengeluaran | ✅ | ✅ |
| Mengedit | ✅ semua | ✅ hanya catatannya sendiri |
| Menghapus | ✅ | ❌ |

Hanya owner yang bisa menghapus, supaya jejak keuangan tidak hilang.

## Letak kode

| Bagian | File |
|---|---|
| Panel | `app/Filament/Resources/ExpenseResource.php` |
| Hak akses | `app/Policies/ExpensePolicy.php` |
| Test | `tests/Feature/RbacAccessTest.php` |
