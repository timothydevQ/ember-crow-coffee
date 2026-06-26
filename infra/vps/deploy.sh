#!/usr/bin/env bash
# Zero-downtime release to the VPS (Capistrano-style), driven from your laptop or CI.
#
#   ./infra/vps/deploy.sh ember-vps            # deploy
#   ./infra/vps/deploy.sh ember-vps --rollback # point `current` back at the previous release
#
#  /srv/ember/
#    releases/20261204-201500/web/        ← a complete, immutable WordPress tree per release
#    shared/wp-config.php, shared/uploads ← persist across releases (symlinked in)
#    current → releases/<latest>          ← nginx root; switched with one atomic `mv -T`
#
# Build happens locally/CI (Composer + esbuild); the server only receives files. The switch
# is atomic, so requests are served by either the old or the new release — never a mix.
set -euo pipefail
HOST="${1:?usage: deploy.sh <ssh-host> [--rollback]}"
ACTION="${2:-deploy}"
APP=/srv/ember
KEEP=5
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
STAMP="$(date -u +%Y%m%d-%H%M%S)"
R="$APP/releases/$STAMP"
log() { printf '\033[1;33m==>\033[0m %s\n' "$*"; }
remote() { ssh "$HOST" "$@"; }

switch_to() { # atomic symlink swap + reload PHP (clears OPcache, validate_timestamps=0) + clear page cache
  remote "ln -sfn '$1' '$APP/current.tmp' && mv -Tf '$APP/current.tmp' '$APP/current' \
    && sudo systemctl reload php8.3-fpm && sudo find /var/cache/nginx/ember -type f -delete"
}

if [[ "$ACTION" == "--rollback" ]]; then
  PREV="$(remote "ls -1dt $APP/releases/* | sed -n 2p")"
  [[ -n "$PREV" ]] || { echo "No previous release."; exit 1; }
  log "Rolling back to $PREV"
  switch_to "$PREV"
  remote "wp --path=$APP/current/web/wp cache flush --quiet"
  log "Rolled back."; exit 0
fi

log "Build"
BUILD="$(mktemp -d)"; trap 'rm -rf "$BUILD"' EXIT
(cd "$ROOT" && composer install --no-dev --optimize-autoloader --no-interaction --quiet)
(cd "$ROOT/wp-content/themes/ember-elementor" && npm ci --silent && npm run build --silent)
mkdir -p "$BUILD/web"
WPVER="$(remote "wp --path=$APP/current/web/wp core version 2>/dev/null" || true)"
(cd "$BUILD/web" && wp core download --path=wp --skip-content ${WPVER:+--version="$WPVER"} --quiet)
mkdir -p "$BUILD/web/wp/wp-content"
rsync -a --exclude node_modules --exclude src --exclude '*.map' --exclude build.mjs --exclude 'package*.json' \
  "$ROOT/wp-content/" "$BUILD/web/wp/wp-content/"
# Front controller at web/ so the docroot is web/ and WordPress core sits in web/wp/.
cat > "$BUILD/web/index.php" <<'PHP'
<?php define( 'WP_USE_THEMES', true ); require __DIR__ . '/wp/wp-blog-header.php';
PHP

log "Upload release $STAMP"
remote "mkdir -p '$R'"
rsync -az --delete "$BUILD/" "$HOST:$R/"
remote "ln -s $APP/shared/wp-config.php $R/web/wp/wp-config.php \
  && rm -rf $R/web/wp/wp-content/uploads && ln -s $APP/shared/uploads $R/web/wp/wp-content/uploads"

log "Preflight against the new release (before it receives traffic)"
remote "wp --path=$R/web/wp core is-installed && wp --path=$R/web/wp plugin verify-checksums --all --quiet || true"

log "Backup DB"
remote "wp --path=$APP/current/web/wp db export $APP/backups/pre-$STAMP.sql --quiet 2>/dev/null || true"

log "Switch"
switch_to "$R"
trap 'log "Post-switch step failed — rolling back"; "$0" "$HOST" --rollback; exit 1' ERR

log "Migrate"
remote "cd $R && wp --path=web/wp core update-db --quiet && (wp --path=web/wp wc update --quiet || true) \
  && wp --path=web/wp plugin activate woocommerce elementor ember-core --quiet \
  && (wp --path=web/wp elementor flush-css --quiet || true) && wp --path=web/wp rewrite flush --quiet && wp --path=web/wp cache flush --quiet"

log "Edge + smoke"
remote "wp --path=$R/web/wp ember purge --quiet" || echo "  (Cloudflare purge not configured)"
SITE="$(remote "wp --path=$R/web/wp option get home")"
bash "$ROOT/tests/smoke/storefront.sh" "$SITE"
remote "wp --path=$R/web/wp ember audit"
trap - ERR

log "Prune (keep $KEEP releases, 14 days of pre-deploy DB dumps)"
remote "ls -1dt $APP/releases/* | tail -n +$((KEEP + 1)) | xargs -r rm -rf; find $APP/backups -name 'pre-*.sql' -mtime +14 -delete"
log "Released $STAMP"
