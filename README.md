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

- **Palette:** espresso black `#12100e`, warm paper text `#efe7da` and one accent, ember orange `#ff6b2c`. Every text colour meets WCAG AA on its background, and body text is 15.5:1.
- **Type:** condensed Archivo (variable width axis) for uppercase display type, and JetBrains Mono for spec labels, prices and the countdown. Both fonts are self-hosted under the OFL.
- **Shape:** square corners, hairline rules and numbered sections (01–05). Products read like a spec line: origin · process · altitude, tasting notes, and a five-step roast meter.
- **Roast countdown** lives in the header and a hero card, and is computed in the browser so pages stay cacheable.

| Shop | Product | Cart |
|---|---|---|
| ![Shop](docs/screenshots/shop.jpg) | ![Product](docs/screenshots/product.jpg) | ![Cart](docs/screenshots/cart.jpg) |

| Mobile home | Mobile product | Full homepage |
|---|---|---|
| ![Mobile home](docs/screenshots/mobile-home.jpg) | ![Mobile product](docs/screenshots/mobile-product.jpg) | [View full page](docs/screenshots/home-full.jpg) |

Product and homepage photographs are Pexels stand-ins and do not show the actual products. They are credited in [scripts/catalog/images/CREDITS.md](scripts/catalog/images/CREDITS.md).

## Quick start

```bash
cp .env.example .env        # set ADMIN_PASSWORD
make up                     # nginx + php-fpm + MariaDB + Redis + Mailpit (mirrors the VPS)
make assets
make provision              # 6 coffees + 5 gear items with photos, pages, menus, subscriptions, wholesale, zones
open http://localhost:8095  # Mailpit on :8027
```

```bash
make test                                   # PHPUnit
node --test tests/js/*.test.mjs             # countdown ↔ roast calendar parity
make roast-plan                             # what to roast next roast day (green grams + batches)
make renewals                               # run due subscription renewals now
make wp ARGS="ember wholesale approve cafe@example.com --credit=2500"
make wp ARGS="ember deliveries --date=2026-12-08"   # driver run sheet
bash tests/smoke/storefront.sh http://localhost:8095
```

## Layout

```
docker-compose.yml + docker/      local nginx/php-fpm stack sharing nginx rules with production
scripts/                          provision · shipping/delivery zones · catalog/ (products, pages, menus, photos)
wp-content/plugins/ember-core/src/
  Roasting/       RoastSchedule*, RoastPlan*, RoastHooks, RoastPlanner (admin)
  Subscriptions/  RenewalSchedule*, Dunning*, Pricing*, Repository, ProductOption, Renewals, MyAccount, LinkController
  Wholesale/      TierPricing*, CreditPolicy*, Accounts, PricingHooks, NetTermsGateway, Invoices
  Delivery/       SlotPlanner*, LocalDeliveryMethod, SlotPicker
  Shipping/       WeightTiers*, WeightRateMethod
  Catalog/        CoffeeProfile*, BrewRatio*, CoffeeAdmin, BrewCalculator
  Security/       SignedLink*, AuthLog, Hardening       Performance/Optimizer
