#!/usr/bin/env bash
# Script instalasi awal (1 kali saja) untuk Ubuntu 24.04 / 26.04 EC2
# Jalankan sebagai root atau dengan sudo: sudo bash setup-ec2.sh
set -euo pipefail

APP_DIR="/var/www/kanda"
DEPLOY_USER="${SUDO_USER:-ubuntu}"

echo "==> [1/7] Bersihkan PPA ondrej lama (jika ada) & update paket sistem..."
rm -f /etc/apt/sources.list.d/ondrej-ubuntu-php*.list /etc/apt/sources.list.d/ondrej-ubuntu-php*.sources
apt-get update -y
apt-get install -y curl git unzip rsync ca-certificates lsb-release gnupg

echo "==> [2/7] Tambah 2GB swap jika memori EC2 <= 2GB (mencegah OOM saat Composer)..."
if [ ! -f /swapfile ] && [ "$(awk '/MemTotal/ {print $2}' /proc/meminfo)" -lt 2500000 ]; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
    echo "Swap 2GB berhasil dibuat."
fi

echo "==> [3/7] Pasang Nginx, MariaDB, dan PHP + ekstensi KANDA dari repo resmi Ubuntu..."
apt-get install -y \
    nginx \
    mariadb-server \
    php-fpm \
    php-cli \
    php-mysql \
    php-mbstring \
    php-xml \
    php-bcmath \
    php-curl \
    php-zip \
    php-gd \
    php-intl \
    php-sqlite3

PHP_VER="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
PHP_FPM_SERVICE="php${PHP_VER}-fpm"
echo "Versi PHP terpasang: ${PHP_VER} (service: ${PHP_FPM_SERVICE})"

echo "==> [4/7] Konfigurasi limit upload PHP ${PHP_VER} sesuai PRD (12M file / 128M post / WITA)..."
cat > "/etc/php/${PHP_VER}/fpm/conf.d/99-kanda.ini" <<'EOF'
upload_max_filesize = 12M
post_max_size = 128M
max_file_uploads = 20
memory_limit = 256M
max_execution_time = 120
date.timezone = Asia/Makassar
EOF
cp "/etc/php/${PHP_VER}/fpm/conf.d/99-kanda.ini" "/etc/php/${PHP_VER}/cli/conf.d/99-kanda.ini"

echo "==> [5/7] Pasang Composer global..."
if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

echo "==> [6/7] Siapkan direktori aplikasi, konfigurasi Nginx, dan sudoers reload PHP-FPM..."
mkdir -p "$APP_DIR"
chown -R "$DEPLOY_USER:www-data" "$APP_DIR"
usermod -aG www-data "$DEPLOY_USER"

cat > /etc/sudoers.d/kanda-deploy <<EOF
$DEPLOY_USER ALL=(ALL) NOPASSWD: /bin/systemctl reload ${PHP_FPM_SERVICE}, /usr/bin/systemctl reload ${PHP_FPM_SERVICE}
EOF
chmod 440 /etc/sudoers.d/kanda-deploy

if [ -f "$APP_DIR/deploy/nginx-kanda.conf" ]; then
    sed "s|php-fpm\.sock|php${PHP_VER}-fpm.sock|g" "$APP_DIR/deploy/nginx-kanda.conf" > /etc/nginx/sites-available/kanda
    ln -sf /etc/nginx/sites-available/kanda /etc/nginx/sites-enabled/kanda
    rm -f /etc/nginx/sites-enabled/default
fi

echo "==> [7/7] Aktifkan layanan MariaDB, ${PHP_FPM_SERVICE}, dan Nginx..."
systemctl enable --now mariadb "$PHP_FPM_SERVICE" nginx
nginx -t && systemctl reload nginx

echo ""
echo "================================================================"
echo "Setup dasar EC2 selesai! (PHP ${PHP_VER} + Nginx + MariaDB)"
echo "Langkah berikutnya:"
echo "  1. Buat database 'kanda' dan user MariaDB."
echo "  2. Buat $APP_DIR/.env, jalankan composer install --no-dev,"
echo "     php artisan key:generate, migrate --seed --force, storage:link."
echo "  3. Jalankan: sudo bash $APP_DIR/deploy/setup-workers.sh (queue worker + scheduler"
echo "     untuk notifikasi agenda) dan isi VAPID_* di .env (php artisan webpush:vapid)."
echo "  4. Tambahkan SSH key & GitHub Secrets untuk auto-deploy CI/CD."
echo "================================================================"
