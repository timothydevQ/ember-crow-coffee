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

