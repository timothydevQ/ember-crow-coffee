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

## Decisions

**A VPS, not shared hosting.** Subscriptions need reliable minute-level cron, a dedicated PHP pool, Redis and fail2ban. GoDaddy cPanel can't offer those predictably. The VPS is provisioned by one idempotent script (`infra/vps/provision.sh`) instead of by hand, so it's reproducible.

**Immutable releases.**
- Each deploy is a complete tree in `releases/<stamp>`. The switch is one atomic `mv -T` of the `current` symlink.
- nginx uses `$realpath_root`, so every request resolves to exactly one release.
- PHP-FPM is reloaded to clear OPcache, which runs with `validate_timestamps=0` for speed.
- Rollback means pointing the symlink back: about one second, with no rebuild.
- Uploads and `wp-config.php` live in `shared/`.

**Cache-safe live content.** The roast countdown ("order in 5h 12m to make Thursday's roast") is computed in the browser from static config: roast weekdays, cutoff hour, closed dates and timezone. HTML stays fully cacheable at both layers. `tests/js` proves the JS and the PHP `RoastSchedule` agree, including across a DST change.

**Pure core, thin adapters.** Every rule with business logic is a plain PHP class with no WordPress dependency, unit-tested with fixed dates. WordPress classes only connect hooks, the database and the UI to them.

**Concurrency.**
- *Renewals:* the row is claimed with an optimistic `UPDATE … WHERE status = <expected>` before creating an order, so the cron and a manual `wp ember renewals run` can't double-bill.
- *Delivery slots:* capacity is re-checked under `GET_LOCK('ec_slot_<date+slot>')` at order creation.

**Email links.** Skip and pause links are HMAC-signed and expiring, and carry the subscription's `link_version`. Any change bumps the version, which revokes every outstanding link. GET shows a confirmation, and only POST acts, because email security scanners pre-fetch links.

## Data

| Table | Purpose |
|---|---|
| `ec_subscriptions` | Status (`active` / `paused` / `past_due` / `cancelled`), `next_renewal` (always a roast day), dunning counters, `link_version` |
| `ec_sub_events` | Append-only history: created, renewal_created, renewed, skipped, paused, payment_pending, cancelled (with reason and actor) |
| `ec_delivery_slots` | One booking per order; `(delivery_date, slot)` indexed for capacity counts and run sheets |

Order meta holds roast-related data:
- `_ec_roast_date`: which roast the order belongs to.
- `_ec_renewal_of`: the subscription a renewal order came from.
- `_ec_invoice_status`, `_ec_invoice_due`, `_ec_po_number`: Net-terms invoice tracking.
- `_ec_delivery`: the booked delivery date and slot.

Order item meta:
- `grind`: the customer's chosen grind.
- `_ec_sub_weeks` and `_ec_sub_id`: the subscription interval and the subscription the line belongs to.
