#!/usr/bin/env bash
# Seeds the sample catalog (6 coffees, 5 pieces of brew gear, a hidden wholesale pack) with
# photos and coffee profiles, then the content pages, static front page and menus.
# Both steps are idempotent: re-running updates in place.
# Catalog data: scripts/catalog/products.php · photos and credits: scripts/catalog/images/
set -euo pipefail
WP_PATH="${WP_PATH:-/var/www/html}"
HERE="$(cd "$(dirname "$0")" && pwd)"
wp() { command wp --path="$WP_PATH" --user="${ADMIN_USER:-roastmaster}" "$@"; }

wp eval-file "$HERE/catalog/seed.php"
wp eval-file "$HERE/catalog/pages.php"
