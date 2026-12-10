#!/usr/bin/env bash
# Script instalasi awal (1 kali saja) untuk Ubuntu 22.04 / 24.04 EC2
# Jalankan sebagai root atau dengan sudo: sudo bash setup-ec2.sh
set -euo pipefail

APP_DIR="/var/www/kanda"
DEPLOY_USER="${SUDO_USER:-ubuntu}"

echo "==> [1/7] Update paket sistem & pasang utilitas dasar..."
apt-get update -y
apt-get install -y software-properties-common curl git unzip rsync ca-certificates lsb-release gnupg

echo "==> [2/7] Tambah 2GB swap jika memori EC2 <= 2GB (mencegah OOM saat Composer)..."
if [ ! -f /swapfile ] && [ "$(awk '/MemTotal/ {print $2}' /proc/meminfo)" -lt 2500000 ]; then
    fallocate -l 2G /swapfile
    chmod 600 /swapfile
    mkswap /swapfile
    swapon /swapfile
    echo '/swapfile none swap sw 0 0' >> /etc/fstab
    echo "Swap 2GB berhasil dibuat."
fi

echo "==> [3/7] Pasang Nginx, MariaDB, dan PHP 8.4 + ekstensi KANDA..."
add-apt-repository -y ppa:ondrej/php
apt-get update -y
apt-get install -y \
    nginx \
    mariadb-server \
    php8.4-fpm \
    php8.4-cli \
    php8.4-mysql \
    php8.4-mbstring \
    php8.4-xml \
    php8.4-bcmath \
    php8.4-curl \
    php8.4-zip \
    php8.4-gd \
    php8.4-intl \
    php8.4-sqlite3

echo "==> [4/7] Konfigurasi limit upload PHP 8.4 sesuai PRD (12M file / 128M post / WITA)..."
cat > /etc/php/8.4/fpm/conf.d/99-kanda.ini <<'EOF'
upload_max_filesize = 12M
post_max_size = 128M
max_file_uploads = 20
memory_limit = 256M
max_execution_time = 120
date.timezone = Asia/Makassar
EOF
cp /etc/php/8.4/fpm/conf.d/99-kanda.ini /etc/php/8.4/cli/conf.d/99-kanda.ini

echo "==> [5/7] Pasang Composer global..."
if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

echo "==> [6/7] Siapkan direktori aplikasi, izin user, dan sudoers reload PHP-FPM..."
mkdir -p "$APP_DIR"
chown -R "$DEPLOY_USER:www-data" "$APP_DIR"
usermod -aG www-data "$DEPLOY_USER"

cat > /etc/sudoers.d/kanda-deploy <<EOF
$DEPLOY_USER ALL=(ALL) NOPASSWD: /bin/systemctl reload php8.4-fpm, /usr/bin/systemctl reload php8.4-fpm
EOF
chmod 440 /etc/sudoers.d/kanda-deploy

echo "==> [7/7] Aktifkan layanan MariaDB, PHP 8.4-FPM, dan Nginx..."
systemctl enable --now mariadb php8.4-fpm nginx

echo ""
echo "================================================================"
echo "Setup dasar EC2 selesai!"
echo "Langkah berikutnya (lihat DEPLOY-EC2.md):"
echo "  1. Buat database 'kanda' dan user MariaDB."
echo "  2. Clone repo GitHub ke $APP_DIR."
echo "  3. Salin deploy/nginx-kanda.conf ke /etc/nginx/sites-available/kanda"
echo "     lalu aktifkan dan reload nginx."
echo "  4. Buat file $APP_DIR/.env, jalankan php artisan key:generate & migrate --seed."
echo "================================================================"
