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

  rules {
    description = "Challenge wp-admin / login from outside allowed countries"
    expression  = "((http.request.uri.path contains \"/wp-admin\" and not http.request.uri.path contains \"admin-ajax.php\") or http.request.uri.path contains \"/wp-login.php\") and not ip.geoip.country in {${join(" ", formatlist("\"%s\"", var.admin_countries))}}"
    action      = "managed_challenge"
  }

  rules {
    description = "Wholesale application + registration: likely bots get a challenge"
    expression  = "(starts_with(http.request.uri.path, \"/wholesale\") or starts_with(http.request.uri.path, \"/my-account\")) and http.request.method eq \"POST\" and cf.client.bot eq false and cf.threat_score gt 14"
    action      = "managed_challenge"
  }
}

# Plan limits apply (Free: 1 rule / 10s period). fail2ban handles slower brute force at the edge too.
resource "cloudflare_ruleset" "rate_limit" {
  zone_id = local.zone_id
  name    = "Ember rate limits"
  kind    = "zone"
  phase   = "http_ratelimit"

  rules {
    description = "Logins + checkout submissions"
    expression  = "(http.request.uri.path contains \"/wp-login.php\" or http.request.uri.path eq \"/my-account/\" or http.request.uri.query contains \"wc-ajax=checkout\") and http.request.method eq \"POST\""
    action      = "managed_challenge"
    ratelimit {
      characteristics     = ["ip.src", "cf.colo.id"]
      period              = 60
      requests_per_period = 8
      mitigation_timeout  = 600
    }
  }
}

# ---------- R2 bucket for nightly backups ----------
resource "cloudflare_r2_bucket" "backups" {
  account_id = var.account_id
  name       = "ember-backups"
  location   = "ENAM"
}
