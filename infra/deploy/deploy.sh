#!/usr/bin/env bash
# Zero-downtime release (Phase 15). Run ON the server as the `deploy` user (never root):
#   infra/deploy/deploy.sh <git-ref>
# Layout: /var/www/smartbarber/{releases/<stamp>, shared/{.env,storage}, current -> releases/<stamp>}
# Steps: fetch → build in a new release dir → migrate (expand-only, see docs/release/migrations.md)
#        → cache → atomic symlink swap → reload FPM → restart Horizon/Reverb → health check.
# If the health check fails the symlink is swapped back automatically (migrations stay: they are
# backwards compatible by policy). Keeps the last 5 releases for rollback.sh.
set -euo pipefail
REF="${1:?usage: deploy.sh <git-ref>}"
BASE="${SB_BASE:-/var/www/smartbarber}"
REPO="${SB_REPO:-git@github.com:rabi3ogabes/Smart_barber.git}"
HEALTH_URL="${SB_HEALTH_URL:-https://smartbarber.app/up}"
KEEP=5

if [[ "$(id -u)" == "0" ]]; then echo "Refusing to deploy as root; run as the deploy user." >&2; exit 1; fi

STAMP="$(date -u +%Y%m%d%H%M%S)"
NEW="$BASE/releases/$STAMP"
PREV="$(readlink -f "$BASE/current" 2>/dev/null || true)"
mkdir -p "$BASE/releases" "$BASE/shared/storage"/{app/public,framework/{cache,sessions,views},logs}

echo "== fetch $REF"
[[ -d "$BASE/repo" ]] || git clone --mirror "$REPO" "$BASE/repo"
git -C "$BASE/repo" fetch --prune origin '+refs/heads/*:refs/heads/*' '+refs/tags/*:refs/tags/*'
mkdir -p "$NEW"
git -C "$BASE/repo" archive "$REF" | tar -x -C "$NEW"
git -C "$BASE/repo" rev-parse "$REF" > "$NEW/REVISION"

echo "== build"
cd "$NEW/backend"
ln -s "$BASE/shared/.env" .env
rm -rf storage && ln -s "$BASE/shared/storage" storage
composer install --no-dev --prefer-dist --no-interaction --no-progress --optimize-autoloader
npm ci --no-audit --no-fund
npm run build
rm -rf node_modules

echo "== preflight (refuses development drivers and missing keys)"
php artisan smartbarber:preflight

echo "== migrate (expand-only migrations; old code keeps working)"
php artisan migrate --force --isolated     # --isolated: if two servers deploy at once, only one migrates

echo "== cache"
php artisan optimize          # config, routes, events, views
php artisan storage:link --relative 2>/dev/null || true

echo "== switch"
ln -sfn "$NEW" "$BASE/current.tmp" && mv -Tf "$BASE/current.tmp" "$BASE/current"
sudo -n /usr/bin/systemctl reload php8.3-fpm   # sudoers allows exactly this command for deploy
php "$BASE/current/backend/artisan" horizon:terminate   # Supervisor restarts it on the new code
php "$BASE/current/backend/artisan" reverb:restart

echo "== health check"
ok=0
for _ in 1 2 3 4 5 6; do
  if curl -fsS -m 5 "$HEALTH_URL" >/dev/null; then ok=1; break; fi
  sleep 5
done
if [[ "$ok" != 1 ]]; then
  echo "Health check failed — switching back to $(basename "${PREV:-none}")." >&2
  if [[ -n "$PREV" ]]; then
    ln -sfn "$PREV" "$BASE/current.tmp" && mv -Tf "$BASE/current.tmp" "$BASE/current"
    sudo -n /usr/bin/systemctl reload php8.3-fpm
    php "$BASE/current/backend/artisan" horizon:terminate
    php "$BASE/current/backend/artisan" reverb:restart
  fi
  exit 1
fi

echo "== prune (keep $KEEP)"
ls -1dt "$BASE/releases"/*/ | tail -n +$((KEEP + 1)) | while read -r old; do
  [[ "$(readlink -f "$old")" == "$(readlink -f "$BASE/current")" ]] || rm -rf -- "$old"
done
echo "deployed $(cat "$BASE/current/REVISION") as $STAMP"
