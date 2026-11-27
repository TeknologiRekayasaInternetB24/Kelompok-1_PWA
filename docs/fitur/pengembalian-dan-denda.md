# Pengembalian & denda

Tombol **Proses Kembali** di Kelola Pesanan, untuk pesanan sewa berstatus **Sedang Disewa**.

## Form pengembalian

| Isian | Keterangan |
|---|---|
| Tanggal kembali aktual | Terisi hari ini, bisa diubah |
| Hari terlambat | Dihitung otomatis |
| Denda overtime | Terisi otomatis, **bisa dikoreksi** (misalnya diberi keringanan) |
| Catatan koreksi denda | Alasan kalau denda diubah |
| Pemeriksaan per barang | Qty, kondisi (Baik / Rusak / Hilang), dan denda rusak atau ganti per barang |
| Metode bayar denda | Tunai, transfer, atau QRIS |

Paket otomatis dipecah ke isinya. Misalnya "Paket Keluarga × 1" muncul sebagai 1 tenda, 4 sleeping bag, dan 1 kompor, supaya kondisi setiap alat bisa dicatat.

## Rumus denda overtime

```
tarif harian   = subtotal pesanan ÷ jumlah hari sewa
denda overtime = tarif harian × hari terlambat
```

Contoh: sewa 2 hari dengan subtotal Rp150.000, jadi tarif harian Rp75.000. Barang kembali terlambat 1 hari, jadi dendanya Rp75.000.

Hari terlambat dihitung per tanggal kalender, bukan per jam.

## Setelah disimpan

1. Data pengembalian dan kondisi setiap barang tercatat.
2. Total denda (overtime + rusak/ganti) dicatat sebagai **pembayaran berstatus Lunas**, jadi ikut terhitung sebagai pemasukan di dasbor owner.
3. Status pesanan menjadi **Selesai**, dan alat kembali tersedia untuk tanggal berikutnya.
4. **File KTP dihapus permanen**, kecuali ada barang hilang.

## Kalau ada barang hilang

- **Stok total** barang itu dikurangi sesuai qty yang hilang.
- Status KTP menjadi **Ditahan**, dan file KTP **tidak dihapus**.
- Catatan pesanan: "Ada barang hilang. KTP ditahan sampai kewajiban selesai."

Setelah pelanggan menyelesaikan kewajibannya, klik **Kembalikan & Hapus KTP**. File KTP lalu dihapus permanen.

## Letak kode

| Bagian | File |
|---|---|
| Proses & rumus | `app/Services/OrderWorkflow.php` (`processReturn`, `lateFineFor`, `releaseHeldKtp`) |
| Form | `app/Filament/Resources/OrderResource.php` (`returnAction`) |
| Tabel | `rental_returns`, `return_items` (lihat `ERD.md`) |
| Test | `tests/Feature/OrderFlowTest.php` |
