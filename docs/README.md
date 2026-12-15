# Dokumentasi Fitur — Adzra Camping

Panduan per fitur: apa gunanya, siapa yang memakai, cara memakainya, aturan yang dijaga sistem, dan letak kodenya.

Dokumen lain di repo ini punya tugas berbeda:

| Dokumen | Isi |
|---|---|
| [`dokumentasi-sistem.md`](dokumentasi-sistem.md) | Alur website, semua fitur, dan struktur database dalam satu dokumen |
| [`rilis-dan-rollback.md`](rilis-dan-rollback.md) | Branch production/development, versi, cara rilis dan rollback |
| [`backup-dan-restore.md`](backup-dan-restore.md) | Backup & restore database, TTL cache otomatis, dan CI GitHub Actions |
| [`PRD.md`](../PRD.md) | Kebutuhan produk (apa yang harus dibangun) |
| [`ERD.md`](../ERD.md) | Struktur tabel database |
| [`dokumentasi.md`](../dokumentasi.md) | Arsitektur teknis, hasil audit, checklist production |

## Peran pengguna

| Peran | Masuk ke | Bisa apa |
|---|---|---|
| **Pelanggan** | Website (`/`) | Pesan sewa atau beli, bayar, unggah KTP, lihat pesanan sendiri |
| **Admin** (kasir) | Panel `/admin` | Proses pesanan, cek KTP, walk-in, kelola barang, catat pengeluaran |
| **Owner** | Panel `/admin` | Semua yang admin bisa, ditambah keuangan, voucher, pengguna, dan pengaturan toko |
| Tamu (belum login) | Website | Lihat katalog dan cek status pesanan |

Rincian hak akses per menu ada di [Pengguna & hak akses](fitur/pengguna-dan-hak-akses.md).

## Alur besar

```
Pelanggan                                   Admin / kasir
─────────                                   ─────────────
Katalog → Keranjang → Checkout + bukti bayar
                         │
                         └─ WhatsApp admin ─▶ Verifikasi bayar
                                               ├─ Sewa: Dibooking
                                               └─ Beli: Dibayar
Datang ke toko, unggah KTP ─────────────────▶ Cek KTP → Pelunasan → Serah terima
                                               (Sedang Disewa)
Kembalikan alat ────────────────────────────▶ Proses kembali + denda → Selesai
                                               (file KTP dihapus otomatis)
```

## Daftar fitur

### Website pelanggan

- [Akun: daftar, masuk, keluar](fitur/akun-dan-login.md)
- [Beranda, katalog & paket](fitur/katalog-dan-paket.md)
- [Keranjang & kode promo](fitur/keranjang-dan-promo.md)
- [Checkout & pembayaran](fitur/checkout-dan-pembayaran.md)
- [Pesanan saya, unggah KTP & nota](fitur/pesanan-pelanggan.md)
- [Cek pesanan tanpa login](fitur/cek-pesanan-publik.md)

### Panel admin (`/admin`)

- [Dasbor kasir & owner](fitur/dasbor.md)
- [Kelola pesanan (online & walk-in)](fitur/kelola-pesanan.md)
- [Pengembalian & denda](fitur/pengembalian-dan-denda.md)
- [KTP & data pribadi](fitur/ktp-dan-data-pribadi.md)
- [Barang, paket & kategori](fitur/inventaris.md)
- [Kode voucher](fitur/kode-voucher.md)
- [Banner promo & pengaturan toko](fitur/konten-dan-pengaturan.md)
- [Pengeluaran toko](fitur/pengeluaran.md)
- [Pengguna & hak akses](fitur/pengguna-dan-hak-akses.md)

### Sistem

- [Otomatisasi, statistik & keamanan](fitur/sistem.md)
