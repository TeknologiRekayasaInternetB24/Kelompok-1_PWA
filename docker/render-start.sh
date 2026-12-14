#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Sesuaikan port Apache dengan variabel PORT dari Render
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

mkdir -p storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/public \
    storage/app/private \
    bootstrap/cache \
    database

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    touch database/database.sqlite
fi

chown -R www-data:www-data storage bootstrap/cache database
chmod -R ug+rwx storage bootstrap/cache database

php artisan storage:link || true
php artisan config:clear
php artisan view:cache
php artisan migrate --force

# Isi data awal sekali saja saat tabel users masih kosong
if [ -n "${SEED_DEFAULT_PASSWORD:-}" ]; then
    USER_COUNT=$(php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo \App\Models\User::count();' 2>/dev/null || echo "0")
    if [ "$USER_COUNT" = "0" ]; then
        php artisan db:seed --force
    fi
fi

chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground
