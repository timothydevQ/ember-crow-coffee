output "nameservers" {
  description = "Set at GoDaddy: Domain → DNS → Nameservers → Change → Enter my own."
  value       = data.cloudflare_zone.site.name_servers
}

output "zone_id" {
  value = local.zone_id
}

output "origin_certificate" {
  description = "→ /etc/ssl/ember/origin.pem on the VPS"
  value       = cloudflare_origin_ca_certificate.origin.certificate
}

output "origin_private_key" {
  description = "→ /etc/ssl/ember/origin.key (terraform output -raw origin_private_key)"
  value       = tls_private_key.origin.private_key_pem
  sensitive   = true
}

output "r2_bucket" {
  value = cloudflare_r2_bucket.backups.name
}
