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

log "PHP-FPM pool (runs as ember, not www-data)"
install -m 644 "$HERE/php-ember.ini" /etc/php/8.3/fpm/conf.d/90-ember.ini
cat > /etc/php/8.3/fpm/pool.d/ember.conf <<'POOL'
[ember]
user = ember
group = www-data
listen = /run/php/ember.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 12
pm.start_servers = 3
pm.min_spare_servers = 2
pm.max_spare_servers = 5
pm.max_requests = 500
php_admin_value[open_basedir] = /srv/ember/:/tmp/:/var/log/ember/:/usr/share/php/
php_admin_value[disable_functions] = exec,passthru,shell_exec,system,proc_open,popen
POOL
rm -f /etc/php/8.3/fpm/pool.d/www.conf
systemctl restart php8.3-fpm

log "MariaDB + Redis"
mysql -e "CREATE DATABASE IF NOT EXISTS ember CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if [[ ! -f /root/.ember-db-pass ]]; then
  openssl rand -hex 24 > /root/.ember-db-pass && chmod 600 /root/.ember-db-pass
fi
DBPASS="$(cat /root/.ember-db-pass)"
mysql -e "CREATE USER IF NOT EXISTS 'ember'@'localhost' IDENTIFIED BY '${DBPASS}'; GRANT ALL ON ember.* TO 'ember'@'localhost'; FLUSH PRIVILEGES;"
sed -i 's/^# *maxmemory .*/maxmemory 256mb/; s/^# *maxmemory-policy .*/maxmemory-policy allkeys-lru/' /etc/redis/redis.conf
systemctl restart redis-server

log "nginx"
install -d /etc/nginx/snippets /var/cache/nginx/ember
install -m 644 "$HERE/nginx/wordpress-common.conf" /etc/nginx/snippets/wordpress-common.conf
install -m 644 "$HERE/nginx/fastcgi-cache.conf" /etc/nginx/snippets/fastcgi-cache.conf
install -m 644 "$HERE/nginx/cloudflare-realip.conf" /etc/nginx/conf.d/cloudflare-realip.conf
sed "s/__DOMAIN__/${DOMAIN}/g" "$HERE/nginx/ember.conf" > /etc/nginx/sites-available/ember.conf
ln -sf /etc/nginx/sites-available/ember.conf /etc/nginx/sites-enabled/ember.conf
rm -f /etc/nginx/sites-enabled/default
install -d -m 700 /etc/ssl/ember
# Authenticated Origin Pulls CA: nginx rejects TLS clients that aren't Cloudflare.
curl -fsSL -o /etc/ssl/ember/cloudflare-origin-pull-ca.pem https://developers.cloudflare.com/ssl/static/authenticated_origin_pull_ca.pem
if [[ ! -f /etc/ssl/ember/origin.pem ]]; then
  echo "  !! Place the Cloudflare Origin CA cert/key (terraform output) at /etc/ssl/ember/origin.pem and origin.key, then: systemctl reload nginx"
  openssl req -x509 -nodes -newkey rsa:2048 -days 7 -subj "/CN=${DOMAIN}" -keyout /etc/ssl/ember/origin.key -out /etc/ssl/ember/origin.pem 2>/dev/null
fi
nginx -t && systemctl reload nginx

log "Firewall: web only from Cloudflare, SSH only from admin"
ufw --force reset >/dev/null
ufw default deny incoming
ufw default allow outgoing
ufw allow from "$ADMIN_IP" to any port 22 proto tcp comment 'admin ssh'
for net in $(curl -fsS https://www.cloudflare.com/ips-v4) $(curl -fsS https://www.cloudflare.com/ips-v6); do
  ufw allow proto tcp from "$net" to any port 80,443 comment 'cloudflare'
done
ufw --force enable

log "SSH hardening"
cat > /etc/ssh/sshd_config.d/90-ember.conf <<'SSH'
PermitRootLogin no
PasswordAuthentication no
KbdInteractiveAuthentication no
MaxAuthTries 3
AllowGroups sudo ember
SSH
systemctl reload ssh

log "fail2ban (bans at Cloudflare edge — set CF token in /etc/fail2ban/ember-cloudflare.env)"
install -m 644 "$HERE/fail2ban/filter.d/ember-wordpress.conf" /etc/fail2ban/filter.d/ember-wordpress.conf
install -m 644 "$HERE/fail2ban/action.d/cloudflare-ember.conf" /etc/fail2ban/action.d/cloudflare-ember.conf
install -m 644 "$HERE/fail2ban/jail.d/ember.local" /etc/fail2ban/jail.d/ember.local
[[ -f /etc/fail2ban/ember-cloudflare.env ]] || install -m 600 /dev/null /etc/fail2ban/ember-cloudflare.env
systemctl restart fail2ban

log "systemd timers"
install -m 644 "$HERE"/systemd/*.service "$HERE"/systemd/*.timer /etc/systemd/system/
systemctl daemon-reload
systemctl enable --now ember-cron.timer ember-backup.timer

log "Log rotation"
cat > /etc/logrotate.d/ember <<'ROT'
/var/log/ember/*.log { weekly rotate 8 compress missingok notifempty copytruncate }
ROT

cat <<DONE

✔ VPS ready. Next:
  1. Put Cloudflare Origin CA cert + key in /etc/ssl/ember/ (terraform output) → systemctl reload nginx
  2. Create $APP/shared/wp-config.php from infra/vps/wp-config.php.example (DB pass: /root/.ember-db-pass)
  3. Add the deploy key to /home/ember/.ssh/authorized_keys
  4. From your laptop: make deploy HOST=ember-vps
DONE
