#!/usr/bin/env bash
# Pasang queue worker (systemd) + scheduler (cron) untuk notifikasi agenda.
# Idempoten; aman dijalankan ulang. Jalankan sekali di server: sudo bash deploy/setup-workers.sh
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/kanda}"
RUN_USER="${RUN_USER:-www-data}"

echo "==> Memasang service queue worker kanda-queue..."
cat > /etc/systemd/system/kanda-queue.service <<EOF
[Unit]
Description=KANDA queue worker
After=network.target mariadb.service

[Service]
User=${RUN_USER}
Group=www-data
WorkingDirectory=${APP_DIR}
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable --now kanda-queue.service

echo "==> Memasang cron scheduler (php artisan schedule:run tiap menit)..."
cat > /etc/cron.d/kanda-scheduler <<EOF
* * * * * ${RUN_USER} cd ${APP_DIR} && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
EOF
chmod 644 /etc/cron.d/kanda-scheduler

echo "==> Selesai. Pastikan .env produksi berisi VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, VAPID_SUBJECT"
echo "    (buat dengan: php artisan webpush:vapid) dan situs diakses lewat HTTPS."
