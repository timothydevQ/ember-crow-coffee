# ---------- Cache ----------
resource "cloudflare_ruleset" "cache" {
  zone_id = local.zone_id
  name    = "Ember cache"
  kind    = "zone"
  phase   = "http_request_cache_settings"

  rules {
    description = "Bypass sessions, carts, checkout, accounts, wholesale, admin, APIs, signed links"
    expression  = local.session
    action      = "set_cache_settings"
    action_parameters { cache = false }
  }

