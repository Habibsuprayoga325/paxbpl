#!/usr/bin/env bash
# Script Deploy Produksi VPS — Dashboard PA × BPL (diadopsi & ditingkatkan dari erpPS/deploy.sh)
# Jalankan di VPS sebagai root/sudo: sudo bash /var/www/dashboard-pa-bpl/deploy/deploy-vps.sh

set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/dashboard-pa-bpl}"
BRANCH="${BRANCH:-main}"
APP_USER="${APP_USER:-www-data}"

cd "${APP_DIR}"

if [ ! -f ".env" ]; then
    echo "GALAT: File .env belum ada di ${APP_DIR}." >&2
    exit 1
fi

# Pastikan tidak pernah men-deploy produksi dengan APP_DEBUG=true atau APP_ENV!=production
if grep -Eq '^APP_DEBUG=true' .env; then
    echo "GALAT KEAMANAN: APP_DEBUG=true terdeteksi di .env! Ubah menjadi APP_DEBUG=false terlebih dahulu." >&2
    exit 1
fi
if ! grep -Eq '^APP_ENV=production' .env; then
    echo "GALAT KEAMANAN: APP_ENV harus disetel ke production di .env!" >&2
    exit 1
fi

MAINTENANCE_ON=0
trap 'if [ "${MAINTENANCE_ON}" -eq 1 ]; then sudo -u "${APP_USER}" php artisan up || true; fi' EXIT

echo "=== [1/8] Tarik kode terbaru dari branch ${BRANCH} ==="
git fetch --all --prune
git pull --ff-only origin "${BRANCH}"

echo "=== [2/8] Pasang dependensi PHP produksi (Composer --no-dev) ==="
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction

echo "=== [3/8] Bangun aset tampilan (Vite) ==="
npm ci --no-audit --no-fund
npm run build

if [ -f "${APP_DIR}/wa-gateway/package.json" ]; then
    echo "=== [4/8] Perbarui dependensi wa-gateway (Node.js) ==="
    if [ -f "${APP_DIR}/wa-gateway/package-lock.json" ]; then
        (cd "${APP_DIR}/wa-gateway" && npm ci --omit=dev --no-audit --no-fund)
    else
        (cd "${APP_DIR}/wa-gateway" && npm install --omit=dev --no-audit --no-fund)
    fi
else
    echo "=== [4/8] Lewati wa-gateway (package.json tidak ditemukan) ==="
fi

echo "=== [5/8] Aktifkan mode pemeliharaan & jalankan migrasi database ==="
sudo -u "${APP_USER}" php artisan down --retry=30 || true
MAINTENANCE_ON=1
sudo -u "${APP_USER}" php artisan migrate --force

echo "=== [6/8] Optimasi cache Laravel & rapikan izin berkas ==="
mkdir -p "${APP_DIR}/storage/app/private/dokumen" "${APP_DIR}/wa-gateway/auth_info"
chown -R "${APP_USER}:${APP_USER}" "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache" "${APP_DIR}/wa-gateway/auth_info"
chmod 600 "${APP_DIR}/.env"
[ -f "${APP_DIR}/wa-gateway/.env" ] && chmod 600 "${APP_DIR}/wa-gateway/.env" && chown "${APP_USER}:${APP_USER}" "${APP_DIR}/wa-gateway/.env"

sudo -u "${APP_USER}" php artisan optimize:clear
sudo -u "${APP_USER}" php artisan config:cache
sudo -u "${APP_USER}" php artisan route:cache
sudo -u "${APP_USER}" php artisan view:cache
sudo -u "${APP_USER}" php artisan storage:link || true

echo "=== [7/8] Muat ulang PHP-FPM, Queue Worker, WA Gateway, & Nginx ==="
PHP_FPM_SVC="$(systemctl list-unit-files 'php*-fpm.service' --no-legend 2>/dev/null | awk '{print $1}' | sort -V | tail -n 1)"
if [ -n "${PHP_FPM_SVC}" ]; then
    systemctl reload "${PHP_FPM_SVC}"
fi
systemctl is-active --quiet pabpl-worker && systemctl restart pabpl-worker || true
systemctl is-active --quiet pabpl-wa-gateway && systemctl restart pabpl-wa-gateway || true
nginx -t && systemctl reload nginx

echo "=== [8/8] Nonaktifkan mode pemeliharaan & uji kesehatan (/up) ==="
sudo -u "${APP_USER}" php artisan up
MAINTENANCE_ON=0

sleep 2
curl -fsS http://127.0.0.1/up >/dev/null && echo "Healthcheck /up: OK" || echo "PERINGATAN: Periksa /up melalui domain HTTPS Anda."
echo "=== DEPLOY PRODUKSI SELESAI ==="
