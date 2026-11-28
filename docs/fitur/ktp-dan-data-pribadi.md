# KTP & data pribadi

KTP dan bukti bayar adalah data paling sensitif di aplikasi ini. Halaman ini menjelaskan cara data itu dijaga.

## Siklus hidup file KTP

```
Pelanggan unggah  ─▶  Menunggu Cek  ─▶  Terverifikasi ─▶  (pesanan selesai/batal) ─▶ DIHAPUS
(status Dibooking)        │
                          └─▶ Ditolak ─▶ pelanggan unggah ulang

Ada barang hilang saat kembali ─▶ Ditahan ─▶ "Kembalikan & Hapus KTP" ─▶ DIHAPUS
```

File KTP **dihapus otomatis** saat pesanan mencapai status akhir (Selesai, Ditolak, Kedaluwarsa, Dibatalkan), kecuali statusnya Ditahan.

## Dua cara mengunggah

| Cara | Untuk siapa | Akses |
|---|---|---|
| Halaman detail pesanan | Pelanggan online yang sudah login | Harus pemilik pesanan |
| **QR Unggah KTP** di menu Aksi | Siapa pun di meja kasir, terutama walk-in tanpa akun | Tautan bertanda tangan (*signed URL*) yang kedaluwarsa 30 menit, tanpa login |

Tautan QR hanya berisi nomor pesanan dan tanda tangan. Mengganti nomor pesanan atau memakai tautan yang sudah lewat 30 menit ditolak (403). Unggahan diterima hanya selama sewa berstatus Dibooking dan KTP belum diverifikasi, jadi tautan yang bocor tidak bisa dipakai setelah barang diserahkan. Halaman unggahnya hanya menampilkan nomor pesanan dan nama depan pelanggan.

## Cara penyimpanan

| Perlindungan | Penjelasan |
|---|---|
| Folder privat | `storage/app/private/ktp/`, tidak bisa dibuka lewat URL publik |
| Terenkripsi | Isi file dienkripsi dengan `APP_KEY`. Orang yang menyalin folder storage tidak bisa melihat fotonya. |
| Nama acak | Nama file berupa UUID, tidak memuat nama atau nomor pesanan |
| Hanya owner & admin | Dibuka lewat `/internal/files/ktp/{id}` dan diperiksa peran pengguna |
| Tidak disimpan browser | Header `Cache-Control: no-store` |
| Tercatat | Setiap kali KTP dibuka, log `ktp.viewed` mencatat siapa, kapan, pesanan mana, dan IP-nya (`storage/logs/laravel.log`) |

> **Penting:** jangan pernah mengganti `APP_KEY` di server yang sudah berisi KTP. File KTP yang sudah ada tidak akan bisa dibuka lagi.

## Bukti bayar

Disimpan di `storage/app/private/payments/`, hanya bisa dibuka owner dan admin lewat `/internal/files/proof/{id}`, dengan header tanpa-cache yang sama. Berbeda dengan KTP, file bukti bayar **tidak dienkripsi dan tidak dihapus**, karena dibutuhkan sebagai catatan keuangan.

## Akun admin dinonaktifkan

Admin yang dinonaktifkan owner langsung kehilangan akses pada klik berikutnya, termasuk ke file KTP dan bukti bayar. Lihat [Akun](akun-dan-login.md#akun-dinonaktifkan-saat-sedang-login).

## Letak kode

| Bagian | File |
|---|---|
| Simpan, baca, hapus | `app/Services/KtpStorage.php` |
| Unggah lewat QR | `app/Http/Controllers/KtpLinkController.php`, aturan di `Order::acceptsKtpUpload()` |
| Penyajian file | `app/Http/Controllers/PrivateFileController.php` |
| Hapus otomatis | `app/Services/OrderWorkflow.php` (`transition`) |
| Test | `tests/Feature/OrderFlowTest.php`, `WalkinFlowTest.php`, `RbacAccessTest.php`, `SecurityHardeningTest.php` |
