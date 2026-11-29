#!/usr/bin/env bash
# Daily encrypted database backup (Phase 15). Consistent snapshot (InnoDB, --single-transaction),
# compressed, encrypted with AES-256 (key file only on the server), uploaded to object storage
# whose lifecycle rule deletes objects after 30 days. Media files live in the same bucket family
# with versioning on, so they are not copied here.
#
# Env: DB_HOST DB_PORT DB_DATABASE DB_USERNAME DB_PASSWORD BACKUP_KEY_FILE BACKUP_DIR
#      BACKUP_S3_URI (e.g. s3://smartbarber-backups/db) — optional; without it the file stays local.
set -euo pipefail
: "${DB_DATABASE:?}" "${DB_USERNAME:?}" "${BACKUP_KEY_FILE:?}"
DIR="${BACKUP_DIR:-/var/backups/smartbarber}"
mkdir -p "$DIR"
STAMP="$(date -u +%Y%m%dT%H%M%SZ)"
OUT="$DIR/${DB_DATABASE}-${STAMP}.sql.gz.enc"
CNF="$(mktemp)"; trap 'rm -f "$CNF"' EXIT
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword=%s\n' "${DB_HOST:-127.0.0.1}" "${DB_PORT:-3306}" "$DB_USERNAME" "${DB_PASSWORD:-}" > "$CNF"

mysqldump --defaults-extra-file="$CNF" --single-transaction --quick --routines --triggers --set-gtid-purged=OFF --no-tablespaces "$DB_DATABASE" \
  | gzip -6 \
  | openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass "file:${BACKUP_KEY_FILE}" -out "$OUT"
sha256sum "$OUT" > "$OUT.sha256"

if [[ -n "${BACKUP_S3_URI:-}" ]]; then
  aws s3 cp "$OUT" "$BACKUP_S3_URI/" --only-show-errors
  aws s3 cp "$OUT.sha256" "$BACKUP_S3_URI/" --only-show-errors
  rm -f "$OUT" "$OUT.sha256"   # the bucket keeps 30 days (lifecycle rule); local disk keeps nothing
else
  find "$DIR" -name '*.sql.gz.enc*' -mtime +30 -delete   # local fallback: 30-day retention
fi
echo "backup ok: $(basename "$OUT")"
