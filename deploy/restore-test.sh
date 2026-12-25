#!/usr/bin/env bash
# Script Uji Pulih Backup (Non-Destructive Restore Drill) — Dashboard PA × BPL
# Menguji hasil backup terbaru ke database sementara `pabpl_restore_test` tanpa menyentuh database produksi.
# Disarankan dijalankan minimal sekali sebelum go-live dan rutin sebulan sekali.

set -euo pipefail

if [ -f "/etc/pabpl-backup.env" ]; then
    # shellcheck disable=SC1091
    source "/etc/pabpl-backup.env"
fi

BACKUP_DIR="${BACKUP_DIR:-/var/backups/pabpl}"
DB_USER="${DB_USER:-pabpl}"
DB_HOST="${DB_HOST:-127.0.0.1}"
DB_PORT="${DB_PORT:-5432}"
TEST_DB="${TEST_DB:-pabpl_restore_test}"
TMP_DIR="$(mktemp -d /tmp/pabpl-restore-drill.XXXXXX)"

cleanup() {
    echo "[Bersih-bersih] Menghapus database uji (${TEST_DB}) & direktori sementara..."
    dropdb -U "${DB_USER}" -h "${DB_HOST}" -p "${DB_PORT}" --if-exists "${TEST_DB}" 2>/dev/null || true
    rm -rf "${TMP_DIR}"
}
trap cleanup EXIT

LATEST_DB="$(find "${BACKUP_DIR}/db" -maxdepth 1 -type f \( -name "*.dump" -o -name "*.dump.gpg" \) -printf "%T@ %p\n" 2>/dev/null | sort -nr | head -n1 | awk '{print $2}')"
LATEST_DOC="$(find "${BACKUP_DIR}/dokumen" -maxdepth 1 -type f \( -name "*.tar.gz" -o -name "*.tar.gz.gpg" \) -printf "%T@ %p\n" 2>/dev/null | sort -nr | head -n1 | awk '{print $2}')"

if [ -z "${LATEST_DB}" ] || [ -z "${LATEST_DOC}" ]; then
    echo "GALAT: File backup DB atau dokumen tidak ditemukan di ${BACKUP_DIR}. Jalankan deploy/backup-vps.sh terlebih dahulu." >&2
    exit 1
fi

echo "=== Uji Pulih Backup Dashboard PA × BPL ==="
echo "DB Backup      : ${LATEST_DB}"
echo "Dokumen Backup : ${LATEST_DOC}"

# 1. Verifikasi checksum SHA-256 jika tersedia
if [ -f "${LATEST_DB}.sha256" ]; then
    echo "[1/4] Verifikasi checksum SHA-256 database..."
    sha256sum -c "${LATEST_DB}.sha256"
fi
if [ -f "${LATEST_DOC}.sha256" ]; then
    echo "[1/4] Verifikasi checksum SHA-256 dokumen..."
    sha256sum -c "${LATEST_DOC}.sha256"
fi

# 2. Dekripsi sementara bila file terenkripsi GPG
DB_WORK="${LATEST_DB}"
DOC_WORK="${LATEST_DOC}"
if [[ "${LATEST_DB}" == *.gpg ]]; then
    if [ -z "${BACKUP_GPG_PASSPHRASE:-}" ]; then
        echo "GALAT: Backup terenkripsi GPG, tetapi BACKUP_GPG_PASSPHRASE belum disetel." >&2
        exit 1
    fi
    DB_WORK="${TMP_DIR}/restore.dump"
    gpg --batch --yes --pinentry-mode loopback --passphrase "${BACKUP_GPG_PASSPHRASE}" --decrypt --output "${DB_WORK}" "${LATEST_DB}"
fi
if [[ "${LATEST_DOC}" == *.gpg ]]; then
    DOC_WORK="${TMP_DIR}/dokumen.tar.gz"
    gpg --batch --yes --pinentry-mode loopback --passphrase "${BACKUP_GPG_PASSPHRASE}" --decrypt --output "${DOC_WORK}" "${LATEST_DOC}"
fi

# 3. Restore ke database sementara & verifikasi jumlah baris tabel utama
echo "[2/4] Membuat database sementara ${TEST_DB} & menjalankan pg_restore..."
dropdb -U "${DB_USER}" -h "${DB_HOST}" -p "${DB_PORT}" --if-exists "${TEST_DB}"
createdb -U "${DB_USER}" -h "${DB_HOST}" -p "${DB_PORT}" "${TEST_DB}"
pg_restore -U "${DB_USER}" -h "${DB_HOST}" -p "${DB_PORT}" -d "${TEST_DB}" --no-owner --no-acl "${DB_WORK}"

echo "[3/4] Memeriksa integritas tabel utama pada database hasil pulih..."
psql -U "${DB_USER}" -h "${DB_HOST}" -p "${DB_PORT}" -d "${TEST_DB}" -c "
SELECT 'users' AS tabel, COUNT(*) AS baris FROM users
UNION ALL SELECT 'kader', COUNT(*) FROM kader
UNION ALL SELECT 'komisariat', COUNT(*) FROM komisariat
UNION ALL SELECT 'pengajuan_lk1', COUNT(*) FROM pengajuan_lk1
UNION ALL SELECT 'berkas', COUNT(*) FROM berkas
UNION ALL SELECT 'workspace_dokumen', COUNT(*) FROM workspace_dokumen;
"

# 4. Uji integritas arsip dokumen PDF & foto
echo "[4/4] Memverifikasi arsip dokumen PDF & foto..."
JUMLAH_FILE="$(tar -tzf "${DOC_WORK}" | grep -v '/$' | wc -l)"
echo "Arsip dokumen valid — total berkas terverifikasi: ${JUMLAH_FILE} berkas."

echo "=== UJI PULIH BERHASIL 100% — Backup siap dipakai untuk pemulihan bencana ==="
