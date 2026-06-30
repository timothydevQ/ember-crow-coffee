# Architecture

```
Customer ─▶ Cloudflare ── WAF · rate limits · edge bans (from fail2ban) · Zaraz (analytics at the edge)
             │  edge cache: anonymous HTML 2h, assets 1y        mTLS (Authenticated Origin Pulls)
             ▼
   GoDaddy VPS (Ubuntu 24.04) — UFW: 443 from Cloudflare only, SSH from admin IP only
             │
           nginx ── FastCGI page cache (10m) ── real client IP from CF-Connecting-IP (Cloudflare ranges only)
             │
           php8.3-fpm  [ember pool, open_basedir, no exec]  OPcache (timestamps off, reset on deploy)
             │
           /srv/ember/current → releases/<stamp>/web/{index.php, wp/}
             │       shared/wp-config.php, shared/uploads (symlinked into every release)
             │
   WordPress · WooCommerce (HPOS) · Elementor · ember-core ── Action Scheduler (systemd timer, every minute)
             │                                    │           ├─ ember_run_renewals (hourly)
          MariaDB  ec_subscriptions,              │           ├─ ember_send_reminders (09:15 daily)
                   ec_sub_events,                 │           ├─ ember_invoice_reminders (weekday 08:30)
                   ec_delivery_slots              │           └─ ember_cf_purge (on product change)
          Redis (unix socket)                     └─ /var/log/ember/auth.log ─▶ fail2ban ─▶ Cloudflare API
                                                  nightly backup.sh ─▶ Cloudflare R2
```

