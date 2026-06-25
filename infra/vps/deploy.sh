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

