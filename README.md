# Ember & Crow Coffee Roasters

A WooCommerce + Elementor store for a fictional small-batch coffee roaster. It's the third project in the series, after [Harbor Commerce](https://github.com/timothydevQ/harbor-commerce) and [Rootbound Plant Co.](https://github.com/timothydevQ/rootbound-plant-co). This one covers recurring revenue, production planning and B2B, and it runs on a **GoDaddy VPS** rather than shared hosting.

![Ember & Crow homepage](docs/screenshots/home.jpg)

| Skill area | Where it lives |
|---|---|
| **Front-end development** | Child theme with its own header/footer, homepage template and design tokens (self-hosted Archivo + JetBrains Mono), size/grind button selectors synced to WooCommerce variations, a live roast countdown computed in the browser (with Node tests proving it matches the PHP schedule, DST included), esbuild hashed assets |
| **Back-end development** | `ember-core` plugin: 3 custom tables, a subscription state machine with optimistic locking, Action Scheduler jobs (hourly renewals, daily reminders, invoice reminders), MySQL named locks for delivery capacity, WP-CLI commands, 38 PHPUnit tests |
| **WordPress / WooCommerce / Elementor** | Subscribe & Save, My Account endpoint, custom payment gateway, 2 custom shipping methods, product data tab, admin Roast Planner page, 3 Elementor widgets |
| **GoDaddy, Cloudflare, hosting** | Hardened Ubuntu VPS (nginx + PHP-FPM pool + MariaDB + Redis), **zero-downtime symlink releases with instant rollback**, Terraform: Origin CA cert, Authenticated Origin Pulls, cache rules, WAF, **R2 backups** |
| **Security** | Firewall allows only Cloudflare IPs on 443, **fail2ban → Cloudflare API edge bans**, signed expiring email links, log-injection-safe auth log, PHP-FPM `open_basedir` + disabled `exec`, mTLS from Cloudflare |
| **Performance** | Two cache layers (Cloudflare edge + nginx FastCGI) with a client-side countdown so pages stay cacheable, OPcache with timestamps off (reset on deploy), Cloudflare Zaraz for analytics with no tag JavaScript in the page, bundle budgets |
| **E-commerce UX / conversion** | Subscribe & Save with yearly-saving copy, roast-date freshness messaging, tasting notes and roast meter, brew calculator (SEO content that sells), cancellation flow that offers skip and pause first |
| **Product pages, journeys, checkout** | "The coffee" and "Brew guide" tabs, cups-per-bag line, delivery time-slot picker with capacity, one-click skip/pause from reminder emails, dunning with pay links |
| **Payments, shipping, plugins** | **Net-30 invoice gateway** with credit limits and overdue blocking, subscription renewals with a pluggable charger, Stripe/PayPal, weight-tier shipping, local van delivery, Composer-pinned plugins |

## Design

The look is deliberately distinct from the two earlier stores. It reads like a dark roastery spec sheet:

