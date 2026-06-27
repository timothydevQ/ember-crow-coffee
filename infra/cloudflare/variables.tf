variable "cloudflare_api_token" {
  description = "Zone Read, DNS Edit, Zone Settings Edit, SSL and Certificates Edit, Cache Rules Edit, WAF Edit, Workers R2 Storage Edit."
  type        = string
  sensitive   = true
}

variable "account_id" {
  description = "Cloudflare account ID (for the R2 bucket)."
  type        = string
}

variable "domain" {
  description = "Apex domain registered at GoDaddy."
  type        = string
  default     = "embercrowcoffee.com"
}

variable "vps_ipv4" {
  description = "GoDaddy VPS public IPv4 (My Products → Servers → your VPS)."
  type        = string
}

variable "html_edge_ttl" {
  type    = number
  default = 7200
}

variable "admin_countries" {
  type    = list(string)
  default = ["US"]
}
