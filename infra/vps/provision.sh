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

log "Packages"
apt-get update -q
apt-get install -yq nginx mariadb-server redis-server php8.3-fpm php8.3-{mysql,redis,curl,gd,intl,mbstring,xml,zip,bcmath,imagick,opcache} \
  ufw fail2ban unattended-upgrades rclone curl jq unzip git acl
dpkg-reconfigure -f noninteractive unattended-upgrades

log "WP-CLI"
if ! command -v wp >/dev/null; then
  curl -fsSL -o /usr/local/bin/wp https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
  chmod +x /usr/local/bin/wp
fi

log "App user + directory layout"
id ember >/dev/null 2>&1 || useradd --system --create-home --home-dir /home/ember --shell /bin/bash ember
install -d -o ember -g www-data -m 2750 "$APP" "$APP/releases" "$APP/shared" "$APP/shared/uploads" "$APP/bin" "$APP/backups"
install -d -o www-data -g ember -m 2770 /var/log/ember
install -d -o ember -g ember -m 700 /home/ember/.ssh
install -m 750 -o ember -g ember "$HERE/backup.sh" "$APP/bin/backup.sh"

