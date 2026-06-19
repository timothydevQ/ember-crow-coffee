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

step "Plugins + theme"
wp plugin activate woocommerce elementor redis-cache two-factor
wp plugin activate woocommerce-gateway-stripe woocommerce-paypal-payments 2>/dev/null || echo "  (gateway plugins missing — composer install)"
wp plugin activate ember-core
wp theme activate ember-elementor
wp redis enable 2>/dev/null || true

step "WooCommerce"
wp option update woocommerce_store_address "88 Roaster Row"
wp option update woocommerce_store_city "Howell"
wp option update woocommerce_default_country "US:MI"
wp option update woocommerce_store_postcode "48843"
wp option update woocommerce_currency "USD"
wp option update woocommerce_weight_unit "oz"
wp option update woocommerce_calc_taxes "yes"
wp option update woocommerce_enable_guest_checkout "no"                  # subscriptions + wholesale need accounts
wp option update woocommerce_enable_signup_and_login_from_checkout "yes"
wp option update woocommerce_registration_generate_password "yes"
wp option update woocommerce_enable_myaccount_registration "yes"
wp option update woocommerce_custom_orders_table_enabled "yes"
wp option update woocommerce_coming_soon "no" 2>/dev/null || true
wp wc tool run install_pages --user="$ADMIN_USER" >/dev/null || true
wp post update "$(wp option get woocommerce_cart_page_id)" --post_content='<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->'
wp post update "$(wp option get woocommerce_checkout_page_id)" --post_content='<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->'

step "Shipping"
bash "$SCRIPTS/setup-shipping.sh"

step "Payments"
wp option update woocommerce_cod_settings --format=json '{"enabled":"no"}'
wp option update woocommerce_ember_net_terms_settings --format=json '{"enabled":"yes","title":"Invoice (Net 30)","terms_days":"30"}'
if [[ -n "${STRIPE_TEST_SECRET_KEY:-}" ]]; then
  wp option update woocommerce_stripe_settings --format=json "$(php -r 'echo json_encode(["enabled"=>"yes","testmode"=>"yes","test_publishable_key"=>getenv("STRIPE_TEST_PUBLISHABLE_KEY"),"test_secret_key"=>getenv("STRIPE_TEST_SECRET_KEY"),"payment_request"=>"yes","saved_cards"=>"yes"]);')"
fi

step "Ember settings"
wp option update ember_core --format=json '{
  "roast_days": [1, 4],
  "roast_cutoff_hour": 20,
  "subscription_discount": 10,
  "subscription_intervals": [1, 2, 3, 4],
  "renewal_reminder_days": 3,
  "dunning_retry_days": [1, 3, 7],
  "free_shipping_oz": 0,
  "free_shipping_subtotal": 45,
  "wholesale_min_lb": 5,
  "wholesale_tiers": {"0": 25, "20": 30, "50": 35},
  "delivery_zips": ["48843", "48855", "48116", "48114", "48836"],
  "delivery_slots": {"morning": ["09:00", "12:00", 6], "afternoon": ["13:00", "17:00", 8]},
  "delivery_days": [2, 5],
  "delivery_lead_hours": 18
}'

step "Catalog, pages and menus"
bash "$SCRIPTS/seed-catalog.sh"

wp cache flush
printf '\nDone → %s  |  admin: %s/wp-admin  |  mail: http://localhost:8027\n' "$SITE_URL" "$SITE_URL"
