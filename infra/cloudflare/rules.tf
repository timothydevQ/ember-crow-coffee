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

  rules {
    description = "Static assets 1 year"
    expression  = "http.request.uri.path.extension in {\"css\" \"js\" \"woff2\" \"webp\" \"avif\" \"jpg\" \"jpeg\" \"png\" \"svg\"}"
    action      = "set_cache_settings"
    action_parameters {
      cache = true
      edge_ttl {
        mode    = "override_origin"
        default = 31536000
      }
      browser_ttl {
        mode    = "override_origin"
        default = 31536000
      }
    }
  }

  rules {
    description = "Anonymous HTML (roast countdown is computed client-side, so pages are cache-safe)"
    expression  = "not (${local.session})"
    action      = "set_cache_settings"
    action_parameters {
      cache = true
      edge_ttl {
        mode    = "override_origin"
        default = var.html_edge_ttl
      }
      browser_ttl { mode = "bypass" }
      cache_key {
        ignore_query_strings_order = true
        custom_key {
          query_string {
            exclude = ["utm_source", "utm_medium", "utm_campaign", "utm_content", "utm_term", "gclid", "fbclid"]
          }
        }
      }
    }
  }
}

# ---------- WAF ----------
resource "cloudflare_ruleset" "waf" {
  zone_id = local.zone_id
  name    = "Ember WAF"
  kind    = "zone"
  phase   = "http_request_firewall_custom"

  rules {
    description = "Block XML-RPC, secrets, PHP in uploads"
    expression  = "(http.request.uri.path contains \"xmlrpc.php\") or (http.request.uri.path contains \"/.env\") or (http.request.uri.path contains \"/.git\") or (http.request.uri.path contains \"wp-config\") or (http.request.uri.path contains \"/wp-content/uploads/\" and http.request.uri.path.extension eq \"php\")"
    action      = "block"
  }

