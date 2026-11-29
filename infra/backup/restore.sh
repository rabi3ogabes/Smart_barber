#!/usr/bin/env bash
# Restore an encrypted backup into a database (Phase 15). Refuses to overwrite a database that
# has tables unless FORCE=1 — restore into a new database, check it, then switch.
# Usage: restore.sh <file.sql.gz.enc> <target_database>
# Env: DB_HOST DB_PORT DB_USERNAME DB_PASSWORD BACKUP_KEY_FILE
set -euo pipefail
FILE="${1:?backup file}"; TARGET="${2:?target database}"
: "${DB_USERNAME:?}" "${BACKUP_KEY_FILE:?}"
[[ -f "$FILE.sha256" ]] && sha256sum -c "$FILE.sha256" >/dev/null
CNF="$(mktemp)"; trap 'rm -f "$CNF"' EXIT
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword=%s\n' "${DB_HOST:-127.0.0.1}" "${DB_PORT:-3306}" "$DB_USERNAME" "${DB_PASSWORD:-}" > "$CNF"
EXISTING="$(mysql --defaults-extra-file="$CNF" -N -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='${TARGET}'")"
if [[ "$EXISTING" != "0" && "${FORCE:-0}" != "1" ]]; then
  echo "Refusing: ${TARGET} already has ${EXISTING} tables (set FORCE=1 to overwrite)." >&2; exit 1
fi
mysql --defaults-extra-file="$CNF" -e "CREATE DATABASE IF NOT EXISTS \`${TARGET}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass "file:${BACKUP_KEY_FILE}" -in "$FILE" | gunzip | mysql --defaults-extra-file="$CNF" "$TARGET"
echo "restore ok: ${TARGET}"
