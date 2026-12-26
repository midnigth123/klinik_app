#!/usr/bin/env bash
# ==============================================================================
# Script Backup Otomatis Multi-Tenant SimKlinik & RME (Linux / Docker)
# Jalankan via cron harian, misal pukul 02:00 WIB:
#   0 2 * * * /path/to/klinik_app/scripts/backup_all_tenants.sh >> /var/log/klinik_backup.log 2>&1
# ==============================================================================
set -euo pipefail

CONTAINER_DB="${CONTAINER_DB:-klinik_rme_db_prod}"
DB_ROOT_PASSWORD="${DB_ROOT_PASSWORD:-}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/klinik}"
RETENTION_DAYS="${RETENTION_DAYS:-30}"

if [[ -z "$DB_ROOT_PASSWORD" ]]; then
    echo "[ERROR] $(date '+%F %T') DB_ROOT_PASSWORD belum disetel." >&2
    exit 1
fi

mkdir -p "$BACKUP_DIR"
STAMP="$(date '+%Y%m%d_%H%M%S')"
OUT_FILE="${BACKUP_DIR}/simklinik_all_${STAMP}.sql.gz"

echo "[INFO] $(date '+%F %T') Memulai backup semua database dari container ${CONTAINER_DB}..."

docker exec -e MYSQL_PWD="$DB_ROOT_PASSWORD" "$CONTAINER_DB" \
    mysqldump -u root --all-databases --single-transaction --routines --triggers --events \
    | gzip -9 > "$OUT_FILE"

if [[ ! -s "$OUT_FILE" ]]; then
    echo "[ERROR] $(date '+%F %T') File backup kosong: ${OUT_FILE}" >&2
    exit 1
fi

echo "[OK] $(date '+%F %T') Backup selesai: ${OUT_FILE} ($(du -h "$OUT_FILE" | cut -f1))"

# Hapus backup lokal lebih lama dari RETENTION_DAYS
find "$BACKUP_DIR" -name "simklinik_all_*.sql.gz" -type f -mtime +"$RETENTION_DAYS" -delete
echo "[INFO] $(date '+%F %T') Pembersihan backup > ${RETENTION_DAYS} hari selesai."

# Opsional: Sinkronisasi ke penyimpanan off-site (aktifkan jika rclone sudah dikonfigurasi)
# rclone copy "$OUT_FILE" remote:klinik-backups/
