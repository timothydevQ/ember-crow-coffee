# Cloudflare in front of a GoDaddy VPS: DNS, Full-Strict TLS with an Origin CA cert generated
# here, Authenticated Origin Pulls, cache rules, WAF, rate limits, and an R2 bucket for backups.

terraform {
  required_version = ">= 1.6"
  required_providers {
    cloudflare = {
      source  = "cloudflare/cloudflare"
      version = "~> 4.40"
    }
    tls = {
      source  = "hashicorp/tls"
      version = "~> 4.0"
    }
  }
}

provider "cloudflare" {
  api_token = var.cloudflare_api_token
}

data "cloudflare_zone" "site" {
  name = var.domain
}

locals {
  zone_id = data.cloudflare_zone.site.id

  session = join(" or ", [
    "starts_with(http.request.uri.path, \"/cart\")",
    "starts_with(http.request.uri.path, \"/checkout\")",
    "starts_with(http.request.uri.path, \"/my-account\")",
    "starts_with(http.request.uri.path, \"/wholesale\")",
    "http.request.uri.path contains \"/wp-admin\"",
    "http.request.uri.path contains \"/wp-login.php\"",
    "starts_with(http.request.uri.path, \"/wp-json\")",
    "http.request.uri.query contains \"wc-ajax\"",
    "http.request.uri.query contains \"add-to-cart\"",
    "http.request.uri.query contains \"ec_link\"",
    "http.cookie contains \"wordpress_logged_in_\"",
    "http.cookie contains \"woocommerce_items_in_cart\"",
    "http.cookie contains \"wp_woocommerce_session_\"",
    "http.request.method ne \"GET\"",
  ])
}
