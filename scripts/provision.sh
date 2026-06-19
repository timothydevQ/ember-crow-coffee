#!/usr/bin/env bash
# Idempotent store setup. Local:  make provision   ·   VPS: sudo -u ember bash scripts/provision.sh
set -euo pipefail

: "${SITE_URL:=http://localhost:8095}"
: "${SITE_TITLE:=Ember & Crow Coffee Roasters}"
: "${ADMIN_USER:=roastmaster}"
: "${ADMIN_EMAIL:=admin@ember.local}"
: "${ADMIN_PASSWORD:?Set ADMIN_PASSWORD}"
WP_PATH="${WP_PATH:-/var/www/html}"
SCRIPTS="$(cd "$(dirname "$0")" && pwd)"

wp() { command wp --path="$WP_PATH" "$@"; }
step() { printf '\n\033[1;33m==>\033[0m %s\n' "$*"; }

step "WordPress"
wp core is-installed 2>/dev/null || wp core install --url="$SITE_URL" --title="$SITE_TITLE" \
  --admin_user="$ADMIN_USER" --admin_email="$ADMIN_EMAIL" --admin_password="$ADMIN_PASSWORD" --skip-email
wp option update timezone_string 'America/Detroit'
wp option update blog_public 0
wp rewrite structure '/%postname%/' --hard
wp plugin delete hello akismet 2>/dev/null || true

