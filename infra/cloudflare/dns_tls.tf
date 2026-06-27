resource "cloudflare_record" "apex" {
  zone_id = local.zone_id
  name    = "@"
  type    = "A"
  content = var.vps_ipv4
  proxied = true
}

resource "cloudflare_record" "www" {
  zone_id = local.zone_id
  name    = "www"
  type    = "CNAME"
  content = var.domain
  proxied = true
}

resource "cloudflare_record" "dmarc" {
  zone_id = local.zone_id
  name    = "_dmarc"
  type    = "TXT"
  content = "v=DMARC1; p=quarantine; rua=mailto:dmarc@${var.domain}"
}

# ---- Origin certificate: key + CSR generated here, signed by Cloudflare's Origin CA ----
resource "tls_private_key" "origin" {
  algorithm   = "ECDSA"
  ecdsa_curve = "P256"
}

resource "tls_cert_request" "origin" {
  private_key_pem = tls_private_key.origin.private_key_pem
  subject {
    common_name  = var.domain
    organization = "Ember & Crow Coffee Roasters"
  }
  dns_names = [var.domain, "*.${var.domain}"]
}

resource "cloudflare_origin_ca_certificate" "origin" {
  csr                = tls_cert_request.origin.cert_request_pem
  hostnames          = [var.domain, "*.${var.domain}"]
  request_type       = "origin-ecc"
  requested_validity = 5475 # 15 years — only Cloudflare trusts it, so it's useless to anyone bypassing the proxy
}

# Only Cloudflare (presenting its client cert) can complete TLS to the VPS.
resource "cloudflare_authenticated_origin_pulls" "zone" {
  zone_id = local.zone_id
  enabled = true
}

resource "cloudflare_zone_settings_override" "site" {
  zone_id = local.zone_id
  settings {
    ssl                      = "strict"
    always_use_https         = "on"
    automatic_https_rewrites = "on"
    min_tls_version          = "1.2"
    tls_1_3                  = "on"
    http3                    = "on"
    brotli                   = "on"
    early_hints              = "on"
    rocket_loader            = "off"
    browser_cache_ttl        = 0
  }
}
