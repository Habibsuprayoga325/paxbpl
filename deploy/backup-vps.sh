#!/usr/bin/env bash
# Script Backup Harian VPS — PostgreSQL 16 + Seluruh Arsip Dokumen Privat & Publik
# Retensi lokal dibatasi 7 hari (hemat disk SSD 60 GB) + sinkronisasi opsional ke Off-Site Object Storage (30 hari)
#
# Pasang di cron (mis. pukul 02.00 WIB):
#   0 2 * * * /var/www/dashboard-pa-bpl/deploy/backup-vps.sh >> /var/log/pabpl-backup.log 2>&1
#
# Variabel lingkungan opsional (dapat diletakkan di /etc/pabpl-backup.env dengan chmod 600):
#   LOCAL_RETENTION_DAYS=7          # Retensi lokal di VPS (default 7 hari; saran 3–7 hari)
#   REMOTE_RETENTION_DAYS=30        # Retensi di Object Storage luar server (default 30 hari)
#   BACKUP_GPG_PASSPHRASE="..."     # Jika diisi, file backup dienkripsi AES-256 sebelum disimpan/diunggah
#   RCLONE_REMOTE="biznetgio:pabpl-backups"   # Nama remote rclone (mis. Biznet Gio NEO Object Storage)
#   S3_BUCKET="s3://pabpl-backups"            # Alternatif memakai AWS CLI kompatibel S3
#   S3_ENDPOINT="https://nos.wjv-1.neo.id"    # Endpoint S3 Biznet Gio Object Storage

set -euo pipefail
umask 077

if [ -f "/etc/pabpl-backup.env" ]; then
    # shellcheck disable=SC1091
    source "/etc/pabpl-backup.env"
fi

APP_DIR="${APP_DIR:-/var/www/dashboard-pa-bpl}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/pabpl}"
DB_NAME="${DB_NAME:-pabpl}"
DB_USER="${DB_USER:-pabpl}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
LOCAL_RETENTION_DAYS="${LOCAL_RETENTION_DAYS:-7}"
REMOTE_RETENTION_DAYS="${REMOTE_RETENTION_DAYS:-30}"
TANGGAL="$(date +%Y-%m-%d_%H%M)"

mkdir -p "${BACKUP_DIR}/db" "${BACKUP_DIR}/dokumen"
chmod 700 "${BACKUP_DIR}" "${BACKUP_DIR}/db" "${BACKUP_DIR}/dokumen"

DB_FILE="${BACKUP_DIR}/db/pabpl_${TANGGAL}.dump"
DOC_FILE="${BACKUP_DIR}/dokumen/dokumen_${TANGGAL}.tar.gz"

echo "=== [${TANGGAL}] Mulai Backup Harian Dashboard PA × BPL ==="

echo "[1/5] Backup database PostgreSQL (${DB_NAME})..."
pg_dump -U "${DB_USER}" -h "${DB_HOST}" -p "${DB_PORT}" -Fc --no-owner --no-acl "${DB_NAME}" > "${DB_FILE}"
pg_restore -l "${DB_FILE}" > /dev/null
chmod 600 "${DB_FILE}"

echo "[2/5] Backup arsip dokumen PDF, foto, & aset unggahan (storage/app/private & storage/app/public)..."
TAR_TARGETS=()
[ -d "${APP_DIR}/storage/app/private" ] && TAR_TARGETS+=("private")
[ -d "${APP_DIR}/storage/app/public" ] && TAR_TARGETS+=("public")

if [ "${#TAR_TARGETS[@]}" -eq 0 ]; then
    echo "PERINGATAN: Folder storage/app/private dan public tidak ditemukan di ${APP_DIR}" >&2
    exit 1
fi

tar -czf "${DOC_FILE}" -C "${APP_DIR}/storage/app" "${TAR_TARGETS[@]}"
tar -tzf "${DOC_FILE}" > /dev/null
chmod 600 "${DOC_FILE}"

if [ -n "${BACKUP_GPG_PASSPHRASE:-}" ]; then
    echo "[3/5] Enkripsi arsip backup dengan AES-256 (GPG)..."
    gpg --batch --yes --pinentry-mode loopback --passphrase "${BACKUP_GPG_PASSPHRASE}" \
        --symmetric --cipher-algo AES256 --output "${DB_FILE}.gpg" "${DB_FILE}"
    gpg --batch --yes --pinentry-mode loopback --passphrase "${BACKUP_GPG_PASSPHRASE}" \
        --symmetric --cipher-algo AES256 --output "${DOC_FILE}.gpg" "${DOC_FILE}"
    rm -f "${DB_FILE}" "${DOC_FILE}"
    DB_FILE="${DB_FILE}.gpg"
    DOC_FILE="${DOC_FILE}.gpg"
    chmod 600 "${DB_FILE}" "${DOC_FILE}"
else
    echo "[3/5] Enkripsi GPG dilewati (isi BACKUP_GPG_PASSPHRASE di /etc/pabpl-backup.env untuk enkripsi at-rest)."
fi

sha256sum "${DB_FILE}" > "${DB_FILE}.sha256"
sha256sum "${DOC_FILE}" > "${DOC_FILE}.sha256"
chmod 600 "${DB_FILE}.sha256" "${DOC_FILE}.sha256"

echo "[4/5] Sinkronisasi backup ke penyimpanan luar server (off-site Object Storage)..."
if [ -n "${RCLONE_REMOTE:-}" ] && command -v rclone >/dev/null 2>&1; then
    rclone copy "${DB_FILE}" "${RCLONE_REMOTE}/db/"
    rclone copy "${DB_FILE}.sha256" "${RCLONE_REMOTE}/db/"
    rclone copy "${DOC_FILE}" "${RCLONE_REMOTE}/dokumen/"
    rclone copy "${DOC_FILE}.sha256" "${RCLONE_REMOTE}/dokumen/"
    rclone delete --min-age "${REMOTE_RETENTION_DAYS}d" "${RCLONE_REMOTE}/db/"
    rclone delete --min-age "${REMOTE_RETENTION_DAYS}d" "${RCLONE_REMOTE}/dokumen/"
    echo "   -> Unggah off-site rclone (${RCLONE_REMOTE}) berhasil (retensi ${REMOTE_RETENTION_DAYS} hari)."
elif [ -n "${S3_BUCKET:-}" ] && command -v aws >/dev/null 2>&1; then
    AWS_EXTRA=()
    [ -n "${S3_ENDPOINT:-}" ] && AWS_EXTRA+=(--endpoint-url "${S3_ENDPOINT}")
    aws "${AWS_EXTRA[@]}" s3 cp "${DB_FILE}" "${S3_BUCKET}/db/" --only-show-errors
    aws "${AWS_EXTRA[@]}" s3 cp "${DB_FILE}.sha256" "${S3_BUCKET}/db/" --only-show-errors
    aws "${AWS_EXTRA[@]}" s3 cp "${DOC_FILE}" "${S3_BUCKET}/dokumen/" --only-show-errors
    aws "${AWS_EXTRA[@]}" s3 cp "${DOC_FILE}.sha256" "${S3_BUCKET}/dokumen/" --only-show-errors
    echo "   -> Unggah off-site S3 (${S3_BUCKET}) berhasil (atur Lifecycle Rule ${REMOTE_RETENTION_DAYS} hari di bucket)."
else
    echo "   -> PERINGATAN: Off-site backup belum dikonfigurasi (atur RCLONE_REMOTE atau S3_BUCKET di /etc/pabpl-backup.env)."
fi

echo "[5/5] Bersihkan salinan lokal lebih lama dari ${LOCAL_RETENTION_DAYS} hari..."
find "${BACKUP_DIR}/db" -type f \( -name "*.dump" -o -name "*.dump.gpg" -o -name "*.sha256" \) -mtime "+${LOCAL_RETENTION_DAYS}" -delete
find "${BACKUP_DIR}/dokumen" -type f \( -name "*.tar.gz" -o -name "*.tar.gz.gpg" -o -name "*.sha256" \) -mtime "+${LOCAL_RETENTION_DAYS}" -delete

echo "=== Backup selesai (${TANGGAL}) | DB: $(du -h "${DB_FILE}" | awk '{print $1}') | Dokumen: $(du -h "${DOC_FILE}" | awk '{print $1}') ==="
