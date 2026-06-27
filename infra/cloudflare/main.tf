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

