# Rilis dan Rollback

## Branch

| Branch | Untuk apa | Siapa yang push |
|---|---|---|
| `development` | Tempat menggabungkan fitur baru. Server development/staging mengambil dari sini. | Lewat pull request dari branch fitur |
| `production` | Kode yang sedang jalan di server production. Hanya berisi versi yang sudah dirilis. | Hanya saat rilis (merge dari `development`) |
| `feature/<nama>` | Satu fitur atau perbaikan. Dibuat dari `development`. | Anggota yang mengerjakan |

Alurnya: `feature/<nama>` → pull request ke `development` → dites → merge ke `production` → beri tag versi.

## Versi

Setiap rilis ke `production` diberi tag `vMAYOR.MINOR.PATCH`:

- **PATCH** (`v1.0.1`): perbaikan bug, tidak ada fitur baru.
- **MINOR** (`v1.1.0`): fitur baru yang tidak merusak data atau alur lama.
- **MAYOR** (`v2.0.0`): perubahan besar, misalnya migrasi database yang tidak bisa dibalik atau alur yang berubah total.

## Cara rilis

```bash
git checkout development && git pull
php artisan test                          # harus lulus semua

git checkout production && git pull
git merge --no-ff development -m "release: v1.1.0"
git tag -a v1.1.0 -m "v1.1.0: <ringkasan perubahan>"
git push origin production v1.1.0
```

Di server production:

```bash
git fetch --tags
git checkout v1.1.0
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan optimize
```

## Cara rollback

Lihat daftar versi: `git tag --sort=-v:refname`

**1. Kembalikan server ke versi sebelumnya** (cepat, untuk keadaan darurat):

```bash
git fetch --tags
git checkout v1.0.0
composer install --no-dev --optimize-autoloader
php artisan optimize
```

Kalau versi yang bermasalah menambah migrasi, jalankan `php artisan migrate:rollback --step=<jumlah migrasi baru>` **sebelum** checkout versi lama. Backup database dulu.

**2. Kembalikan branch `production`** supaya repo sesuai dengan server, tanpa menghapus riwayat:

```bash
git checkout production && git pull
git revert --no-edit -m 1 <hash-merge-rilis-yang-bermasalah>
git tag -a v1.1.1 -m "v1.1.1: rollback perubahan v1.1.0"
git push origin production v1.1.1
```

Jangan hapus atau timpa tag yang sudah di-push. Tag lama adalah titik aman untuk rollback.
