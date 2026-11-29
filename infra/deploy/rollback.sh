#!/usr/bin/env bash
# Roll back to the previous release (or a named one) in seconds (Phase 15). Run as `deploy`:
#   infra/deploy/rollback.sh            # the release before current
#   infra/deploy/rollback.sh 20261215093000
# Code only: the database stays as it is, which is safe because every migration is expand-only
# (docs/release/migrations.md). A data fix uses restore.sh — see docs/release/rollback-plan.md.
set -euo pipefail
BASE="${SB_BASE:-/var/www/smartbarber}"
HEALTH_URL="${SB_HEALTH_URL:-https://smartbarber.app/up}"
if [[ "$(id -u)" == "0" ]]; then echo "Refusing to run as root; run as the deploy user." >&2; exit 1; fi

CURRENT="$(readlink -f "$BASE/current")"
if [[ -n "${1:-}" ]]; then
  TARGET="$BASE/releases/$1"
else
  TARGET="$(ls -1dt "$BASE/releases"/*/ | sed 's:/*$::' | grep -vx "$CURRENT" | head -1)"
fi
[[ -d "$TARGET" ]] || { echo "No such release: $TARGET" >&2; ls -1t "$BASE/releases" >&2; exit 1; }

echo "Rolling back $(basename "$CURRENT") → $(basename "$TARGET") ($(cat "$TARGET/REVISION" 2>/dev/null))"
ln -sfn "$TARGET" "$BASE/current.tmp" && mv -Tf "$BASE/current.tmp" "$BASE/current"
sudo -n /usr/bin/systemctl reload php8.3-fpm
php "$BASE/current/backend/artisan" horizon:terminate
php "$BASE/current/backend/artisan" reverb:restart
curl -fsS -m 5 "$HEALTH_URL" >/dev/null && echo "healthy" || { echo "Health check failed after rollback." >&2; exit 1; }
