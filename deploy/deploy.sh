#!/usr/bin/env bash
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$APP_DIR"

PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
PHP_FPM_SERVICE="php${PHP_VER}-fpm"

echo "==> [KANDA] Mulai deployment di $APP_DIR (PHP ${PHP_VER})"

# Pastikan aplikasi kembali aktif meski terjadi error
cleanup() {
    php artisan up || true
}
trap cleanup EXIT

echo "==> Mengaktifkan mode maintenance sementara..."
php artisan down --retry=30 || true

echo "==> Mengambil kode terbaru dari origin/main..."
git fetch origin main
git reset --hard origin/main

echo "==> Memasang dependensi Composer (production)..."
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

echo "==> Menjalankan migrasi database..."
php artisan migrate --force

echo "==> Memastikan symlink storage publik aktif..."
php artisan storage:link || true

echo "==> Membangun ulang cache konfigurasi, route, dan view..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "==> Memastikan izin folder storage dan bootstrap/cache..."
chgrp -R www-data storage bootstrap/cache || true
chmod -R ug+rwx storage bootstrap/cache || true

echo "==> Memuat ulang queue worker agar memakai kode terbaru..."
php artisan queue:restart || true

echo "==> Memuat ulang ${PHP_FPM_SERVICE}..."
sudo systemctl reload "${PHP_FPM_SERVICE}"

echo "==> Menonaktifkan mode maintenance..."
php artisan up
trap - EXIT

echo "==> Health check lokal (/up)..."
curl -fsS http://127.0.0.1/up > /dev/null
echo "==> [KANDA] Deployment selesai dan aplikasi sehat!"
