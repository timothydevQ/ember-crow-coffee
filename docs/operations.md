# Operations

## From zero to live

1. **GoDaddy:**
   - Buy a VPS (Ubuntu 24.04, 2 vCPU / 4 GB is enough to start).
   - Note its IP and the admin user GoDaddy created.
   - Keep the domain registered at GoDaddy.
2. **Cloudflare:**
   - Add the site.
   - `cd infra/cloudflare`, copy `terraform.tfvars.example` to `terraform.tfvars`, and run `export TF_VAR_cloudflare_api_token=…`.
   - Run `terraform apply`.
3. **GoDaddy DNS:** go to Domain → DNS → Nameservers → *Enter my own* and paste the `nameservers` output. Turn off GoDaddy DNSSEC first.
4. **Provision the VPS:** `export ADMIN_IP=<your IP>; make vps-setup HOST=ember-vps-admin`
5. **Origin certificate:**
   - `terraform output -raw origin_certificate` goes to `/etc/ssl/ember/origin.pem`.
   - `terraform output -raw origin_private_key` goes to `/etc/ssl/ember/origin.key`.
   - Then run `sudo systemctl reload nginx`.
6. **Config and secrets:**
   - Create `/srv/ember/shared/wp-config.php` from `infra/vps/wp-config.php.example`, including the link secret and Cloudflare purge token.
   - Put the fail2ban token in `/etc/fail2ban/ember-cloudflare.env`.
   - Configure the `r2` remote with `rclone config`.
7. **First deploy:** `make deploy HOST=ember-vps`, then on the server run `WP_PATH=/srv/ember/current/web/wp bash scripts/provision.sh` once.
8. **Analytics:** in the Cloudflare dashboard, enable **Zaraz** and add the GA4 tool. No code change is needed.
9. Run `ssh ember-vps wp --path=/srv/ember/current/web/wp ember audit`.

## Deploy, rollback, backups

```bash
make deploy                 # build → upload release → preflight → DB dump → atomic switch → migrate → purge → smoke → audit
make rollback               # previous release, ~1 second
make backup                 # on demand; nightly via ember-backup.timer → R2 (daily 14d / monthly 12m)
```

**Deploy safeguards:**
- If anything fails *after* the switch, the script rolls back automatically.
- The last 5 releases are kept.
- Production deploys run from tags (`v*`) through a GitHub environment that requires reviewers.

**Restore drill (do this quarterly):**
1. `rclone copy r2:ember-backups/daily/db-<stamp>.sql.gz .`
2. Load it into a scratch database.
3. Check `SELECT COUNT(*) FROM ec_subscriptions WHERE status='active'`.

## Security layers

| Layer | Control |
|---|---|
| Edge | WAF (XML-RPC, secrets, PHP in uploads), country challenge on admin, rate limits on login and checkout, **IP bans pushed by fail2ban** |
| Transport | Full-Strict TLS with a Cloudflare Origin CA cert, **Authenticated Origin Pulls** (nginx rejects TLS clients that aren't Cloudflare) |
| Network | UFW: 80/443 from Cloudflare ranges only, SSH from the admin IP only, key-only SSH, no root login |
| Host | Unattended security upgrades, separate `ember` user, PHP-FPM pool with `open_basedir` and `exec`/`shell_exec` disabled |
| WordPress | `DISALLOW_FILE_EDIT/MODS`, Two-Factor plugin, users API hidden, author scans blocked, 12-character password minimum |
| Application | Nonces + ownership checks on every subscription action, signed/expiring/revocable email links, prepared SQL, auth log hardened against log injection |

**fail2ban → Cloudflare.** Behind Cloudflare, every request reaches the server from a Cloudflare IP, so a server-side ban does nothing. Instead:
1. The plugin writes failed logins to `/var/log/ember/auth.log` with the real client IP. nginx restores that IP only for Cloudflare's own ranges.
2. fail2ban counts failures per IP.
3. Its `cloudflare-ember` action creates a zone **IP Access Rule** through the API, so the attacker is blocked at the edge everywhere.

## Performance

| Layer | What |
|---|---|
| Cloudflare | Anonymous HTML 2 h, assets 1 y, Brotli, HTTP/3, Early Hints, Zaraz for third-party tags |
| nginx | FastCGI cache 10 min with stale-while-revalidate, bypassed for sessions; gzip |
| PHP | OPcache 256 MB with `validate_timestamps=0`, JIT, a dedicated pool, Redis over a unix socket |
| WordPress | WooCommerce assets trimmed off non-shop pages, hero preload, WebP sub-sizes, quieter heartbeat |
| Front end | 1.6 KB JS and 7.8 KB CSS gzipped (3.2 KB and 39 KB minified), with gzipped budgets of 4 KB and 12 KB enforced in CI |

Clearing caches:
- **Deploys** clear the nginx cache, reload PHP-FPM (which clears OPcache) and purge Cloudflare.
- **Product edits** purge their own URLs asynchronously.

## Plugins

Third-party plugins are pinned with Composer and changed only through deploys (`DISALLOW_FILE_MODS`). Check for updates weekly with `composer run outdated`. Apply security releases within 48 hours, and test major WooCommerce/Elementor releases on a local copy of production first.

## Launch checklist

- [ ] `wp ember audit` passes
- [ ] Test purchase: one-time, subscription, wholesale Net-30, local delivery slot
- [ ] `wp ember renewals run` creates a renewal order on a test subscription with a backdated `next_renewal`
- [ ] Reminder email links: skip works, a second click shows "expired"
- [ ] Roast Planner totals match a hand count for one roast day
- [ ] `curl -I https://<VPS-IP>` from outside Cloudflare fails (firewall plus origin pulls)
- [ ] fail2ban: 6 bad logins from a test IP create a Cloudflare IP Access Rule
- [ ] R2 shows last night's backup; a restore drill succeeds
- [ ] `cf-cache-status: HIT` on a product page; `X-Ember-Cache: BYPASS` on checkout
