#!/usr/bin/env bash
# Script Backup Harian VPS — PostgreSQL 16 + Arsip PDF Privat (Retensi 30 hari)
# Pasang di cron (mis. pukul 02.00 WIB): 0 2 * * * /var/www/dashboard-pa-bpl/deploy/backup-vps.sh

set -euo pipefail

APP_DIR="/var/www/dashboard-pa-bpl"
BACKUP_DIR="/var/backups/pabpl"
DB_NAME="pabpl"
DB_USER="pabpl"
TANGGAL="$(date +%Y-%m-%d_%H%M)"

mkdir -p "${BACKUP_DIR}/db" "${BACKUP_DIR}/dokumen"
chmod 700 "${BACKUP_DIR}"

echo "[1/3] Backup database PostgreSQL (${DB_NAME})..."
pg_dump -U "${DB_USER}" -h 127.0.0.1 -Fc "${DB_NAME}" > "${BACKUP_DIR}/db/pabpl_${TANGGAL}.dump"

echo "[2/3] Backup arsip dokumen PDF & foto privat..."
tar -czf "${BACKUP_DIR}/dokumen/dokumen_${TANGGAL}.tar.gz" -C "${APP_DIR}/storage/app/private" dokumen

echo "[3/3] Hapus arsip backup lebih dari 30 hari..."
find "${BACKUP_DIR}/db" -type f -name "*.dump" -mtime +30 -delete
find "${BACKUP_DIR}/dokumen" -type f -name "*.tar.gz" -mtime +30 -delete

echo "Backup selesai: ${TANGGAL}"
