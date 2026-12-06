#!/usr/bin/env bash
# Zones: Howell-area local delivery (time slots) + café pickup; US-wide weight-tier shipping.
set -euo pipefail
WP_PATH="${WP_PATH:-/var/www/html}"
wp() { command wp --path="$WP_PATH" --user="${ADMIN_USER:-roastmaster}" "$@"; }

zone_id() { wp wc shipping_zone list --format=json | php -r '$z=json_decode(stream_get_contents(STDIN),true); foreach($z as $r){ if($r["name"]===$argv[1]) echo $r["id"]; }' "$1"; }
ensure_zone() { local id; id="$(zone_id "$1")"; [[ -z "$id" ]] && id="$(wp wc shipping_zone create --name="$1" --order="$2" --porcelain)"; echo "$id"; }
add_method() { grep -q "^$2$" <<<"$(wp wc shipping_zone_method list "$1" --format=csv --fields=method_id)" || wp wc shipping_zone_method create "$1" --method_id="$2" >/dev/null; }

LOCAL="$(ensure_zone 'Livingston County delivery' 1)"
BODY="$(php -r 'echo json_encode(array_map(fn($z)=>["code"=>$z,"type"=>"postcode"], ["48843","48855","48116","48114","48836"]));')"
wp wc shipping_zone_location update "$LOCAL" --body="$BODY" >/dev/null 2>&1 || true
add_method "$LOCAL" ember_local_delivery
add_method "$LOCAL" local_pickup
add_method "$LOCAL" ember_weight_rate

US="$(ensure_zone 'United States' 2)"
wp wc shipping_zone_location update "$US" --body='[{"code":"US","type":"country"}]' >/dev/null 2>&1 || true
add_method "$US" ember_weight_rate
echo "Zones: local=$LOCAL us=$US"
