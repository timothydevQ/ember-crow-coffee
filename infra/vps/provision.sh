#!/usr/bin/env bash
# One-time provisioning + hardening of a fresh GoDaddy VPS (Ubuntu 24.04 LTS).
#   make vps-setup HOST=ember-vps      (copies infra/vps and runs this with sudo)
#
# Result:
#   nginx (FastCGI cache, Cloudflare real-IP) → php8.3-fpm (OPcache, own pool) → MariaDB, Redis
#   UFW: 80/443 from Cloudflare ranges ONLY; SSH from ADMIN_IP only
#   fail2ban: sshd + WordPress auth failures → ban at the Cloudflare edge via API
#   Cloudflare Origin CA certificate (Full-Strict TLS), unattended security upgrades
#   /srv/ember/{releases,shared,current} layout for zero-downtime deploys
#   systemd timers: WordPress/Action Scheduler cron every minute, nightly R2 backup
set -euo pipefail

: "${ADMIN_IP:?export ADMIN_IP=<your static IP> before running (SSH will be locked to it)}"
: "${DOMAIN:=embercrowcoffee.com}"
HERE="$(cd "$(dirname "$0")" && pwd)"
APP=/srv/ember
log() { printf '\n\033[1;33m==>\033[0m %s\n' "$*"; }

[[ $EUID -eq 0 ]] || { echo "run with sudo"; exit 1; }
export DEBIAN_FRONTEND=noninteractive

