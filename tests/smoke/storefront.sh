#!/usr/bin/env bash
# End-to-end smoke test (local Docker or production).  tests/smoke/storefront.sh http://localhost:8095
set -uo pipefail
BASE="${1:-http://localhost:8095}"
JAR="$(mktemp)"; trap 'rm -f "$JAR"' EXIT
pass=0; fail=0
check() { if eval "$2" >/dev/null 2>&1; then echo "  ✓ $1"; pass=$((pass+1)); else echo "  ✗ $1"; fail=$((fail+1)); fi; }
code() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

echo "Pages"
for p in / /shop/ /product/colombia-huila/ /brew-guide/ /wholesale/ /cart/ /my-account/; do
  c=$(code -L "$BASE$p"); check "$p ($c)" "[[ $c == 200 ]]"
done

echo "Security"
# shellcheck disable=SC2034  # read inside the eval strings passed to check()
H="$(curl -sI "$BASE/")"
check "nosniff"                 "grep -qi '^x-content-type-options: nosniff' <<<\"\$H\""
check "xmlrpc blocked"          "[[ \$(code -X POST $BASE/xmlrpc.php) =~ ^(403|404|405)$ ]]"
check "users API hidden"        "[[ \$(code $BASE/wp-json/wp/v2/users) =~ ^(401|403|404)$ ]]"
check "bad signed link → 410"   "[[ \$(code '$BASE/?ec_link=eyJzIjoxfQ.forged') == 410 ]]"

echo "Product page"
# shellcheck disable=SC2034  # read inside the eval strings passed to check()
PDP="$(curl -s "$BASE/product/colombia-huila/")"
check "tasting notes"           "grep -q 'ec-notes' <<<\"\$PDP\""
check "roast meter"             "grep -q 'ec-meter' <<<\"\$PDP\""
check "roasted-to-order note"   "grep -q 'ec-roast-note' <<<\"\$PDP\""
check "subscribe & save option" "grep -q 'name=\"ec_purchase\"' <<<\"\$PDP\""
check "size/grind buttons"      "grep -q 'ec-option' <<<\"\$PDP\""
check "wholesale café pack hidden from retail" "! curl -s '$BASE/shop/' | grep -q '5 lb'"

echo "Brew guide"
check "calculator renders"      "curl -s $BASE/brew-guide/ | grep -q 'data-ec-brew'"

echo; echo "passed=$pass failed=$fail"
[[ $fail -eq 0 ]]
