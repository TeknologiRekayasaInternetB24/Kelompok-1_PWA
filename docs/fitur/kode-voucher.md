# Kode voucher

Menu: **Inventaris & Toko → Kode Voucher**. **Khusus owner.**

## Isian

| Isian | Keterangan |
|---|---|
| Kode | Huruf, angka, `-`, `_`; maksimal 32 karakter. Disimpan dalam huruf besar, dan pelanggan boleh mengetik huruf kecil. |
| Keterangan | Teks yang dilihat pelanggan, misalnya "Diskon Akhir Pekan". Kalau kosong, dibuat otomatis ("Diskon 10%" / "Potongan Rp 20.000"). |
| Jenis | **Potongan Rupiah** atau **Persen** |
| Nilai | Rupiah, atau 1–100 untuk persen |
| Maksimal potongan | Hanya untuk persen. Contoh: 10% maksimal Rp50.000. |
| Minimal belanja | Subtotal minimum agar kode berlaku |
| Kuota | Berapa kali kode boleh dipakai. Kosong berarti tanpa batas. |
| Berlaku mulai / sampai | Kosong berarti tanpa batas waktu |
| Aktif | Matikan untuk menghentikan kode tanpa menghapusnya |

Kolom **Terpakai** di tabel menampilkan pemakaian dibanding kuota, misalnya `12 / 50` atau `3 / ∞`.

## Kapan kode dihitung terpakai

Saat checkout berhasil, bukan saat kode dipasang di keranjang. Penghitungannya memakai penguncian database, jadi dua pelanggan yang checkout bersamaan tidak bisa melewati kuota.

Cara pelanggan memakai kode ada di [Keranjang & kode promo](keranjang-dan-promo.md#kode-promo).

## Letak kode

| Bagian | File |
|---|---|
| Panel | `app/Filament/Resources/PromoCodeResource.php` |
| Aturan berlaku & potongan | `app/Models/PromoCode.php` (`scopeUsable`, `discountFor`) |
| Voucher contoh | `database/seeders/PromoCodeSeeder.php` |
| Test | `tests/Feature/CartAndPromoTest.php` |
