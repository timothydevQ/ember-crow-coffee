# Ember & Crow Coffee Roasters

[![CI](https://github.com/timothydevQ/ember-crow-coffee/actions/workflows/ci.yml/badge.svg)](https://github.com/timothydevQ/ember-crow-coffee/actions/workflows/ci.yml)

A WooCommerce + Elementor store for a fictional small-batch coffee roaster. It's the third project in the series, after [Harbor Commerce](https://github.com/timothydevQ/harbor-commerce) and [Rootbound Plant Co.](https://github.com/timothydevQ/rootbound-plant-co). This one covers recurring revenue, production planning and B2B, and it runs on a **GoDaddy VPS** rather than shared hosting.

![Ember & Crow homepage](docs/screenshots/home.jpg)

| Skill area | Where it lives |
|---|---|
| **Front-end development** | Child theme with its own header/footer, homepage template and design tokens (self-hosted Archivo), size/grind button selectors synced to WooCommerce variations, a live roast countdown computed in the browser (with Node tests proving it matches the PHP schedule, DST included), esbuild hashed assets |
| **Back-end development** | `ember-core` plugin: 3 custom tables, a subscription state machine with optimistic locking, Action Scheduler jobs (hourly renewals, daily reminders, invoice reminders), MySQL named locks for delivery capacity, WP-CLI commands, 38 PHPUnit tests |
| **WordPress / WooCommerce / Elementor** | Subscribe & Save, My Account endpoint, custom payment gateway, 2 custom shipping methods, product data tab, admin Roast Planner page, 3 Elementor widgets |
| **GoDaddy, Cloudflare, hosting** | Hardened Ubuntu VPS (nginx + PHP-FPM pool + MariaDB + Redis), **zero-downtime symlink releases with instant rollback**, Terraform: Origin CA cert, Authenticated Origin Pulls, cache rules, WAF, **R2 backups** |
| **Security** | Firewall allows only Cloudflare IPs on 443, **fail2ban → Cloudflare API edge bans**, signed expiring email links, log-injection-safe auth log, PHP-FPM `open_basedir` + disabled `exec`, mTLS from Cloudflare |
| **Performance** | Two cache layers (Cloudflare edge + nginx FastCGI) with a client-side countdown so pages stay cacheable, OPcache with timestamps off (reset on deploy), Cloudflare Zaraz for analytics with no tag JavaScript in the page, bundle budgets |
| **E-commerce UX / conversion** | Subscribe & Save with yearly-saving copy, roast-date freshness messaging, tasting notes and roast meter, brew calculator (SEO content that sells), cancellation flow that offers skip and pause first |
| **Product pages, journeys, checkout** | "The coffee" and "Brew guide" tabs, cups-per-bag line, delivery time-slot picker with capacity, one-click skip/pause from reminder emails, dunning with pay links |
| **Payments, shipping, plugins** | **Net-30 invoice gateway** with credit limits and overdue blocking, subscription renewals with a pluggable charger, Stripe/PayPal, weight-tier shipping, local van delivery, Composer-pinned plugins |

## In action

These are recorded from the local Docker stack (`make up && make provision`).

**Subscribe & Save:** pick a size and grind with the option buttons, switch to a subscription every 4 weeks, and add it to the bag. The cart shows the 10% subscription price and the roast-day shipping option.

![Choosing a size, grind and subscription, then adding to the bag](docs/screenshots/demo-subscribe.gif)

| Brew calculator | On a phone |
|---|---|
| ![The brew calculator updating the water as the method and dose change](docs/screenshots/demo-brew-calculator.gif) | ![Opening the menu, filtering the shop and opening a coffee on a phone](docs/screenshots/demo-mobile.gif) |
| Change the method or the dose and the water updates as you type. Espresso switches to a 1:2 brew ratio with yield in grams. | Menu, shop filters and a product page at 390 px wide. |

## Design

The look is a bright, plain storefront that lets the coffee photography carry the warmth. It is deliberately distinct from the two earlier stores, Harbor (pine green on white, serif headings) and Rootbound (moss and terracotta on cream, rounded):

- **Palette:** white pages, near-black ink and one brand colour, cobalt `#1e3ccf`, after the blue flame of the roaster's gas burner. Navy `#0f1a3a` for the announcement bar and footer. Every text colour meets WCAG AA; body text is 18:1 and muted text 6.3:1.
- **Type:** one self-hosted family (Archivo, OFL) in sentence case, with tabular figures for prices.
- **Content over decoration:** tasting notes read as a sentence, the roast level is a five-step scale, and the homepage explains the roast week as a timeline built from the store's real settings (cutoff day and time, roast day).
- **Roast countdown** lives in the announcement bar and is computed in the browser, so pages stay cacheable.

| Shop | Product | Brew guide |
|---|---|---|
| ![Shop](docs/screenshots/shop.jpg) | ![Product](docs/screenshots/product.jpg) | ![Brew guide](docs/screenshots/brew-guide.jpg) |

| Cart | Checkout | Wholesale |
|---|---|---|
| ![Cart with a subscription and a kettle](docs/screenshots/cart.jpg) | ![Checkout](docs/screenshots/checkout.jpg) | ![Wholesale](docs/screenshots/wholesale.jpg) |

| Mobile home | Mobile shop | Mobile product |
|---|---|---|
| ![Mobile home](docs/screenshots/mobile-home.jpg) | ![Mobile shop](docs/screenshots/mobile-shop.jpg) | ![Mobile product](docs/screenshots/mobile-product.jpg) |

The whole homepage is in [one tall screenshot](docs/screenshots/home-full.jpg).

**Roast Planner (WP admin):** paid orders and renewals due on a roast day become a list of what to roast. For each coffee it shows the green beans to weigh (allowing for roast loss), how many drum batches that takes, and the grinds to set up. The screenshot is built from nine demo orders placed on the local stack.

![Roast Planner admin page](docs/screenshots/admin-roast-planner.jpg)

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

CI runs on every push and pull request:

- **PHP:** lint, WordPress coding standards (phpcs) and PHPUnit, on PHP 8.1 and 8.3.
- **Front end:** the countdown parity tests, the esbuild build, and gzipped bundle budgets (JS ≤ 4 KB, CSS ≤ 12 KB).
- **Infra:** `terraform fmt` and `validate`, shellcheck, and `nginx -t` on the production config.
- **End to end:** the Docker stack is provisioned, then `wp ember audit`, a renewal run and the smoke test.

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
  Integrations/   CloudflarePurge, Analytics (Zaraz)    Cli/Commands   Support/Installer, Settings
                                                              (* = pure PHP, unit tested)
wp-content/themes/ember-elementor/  tokens, option buttons, coffee tabs, countdown, Elementor widgets
infra/vps/        provision.sh, deploy.sh (releases + rollback), backup.sh (R2), nginx, fail2ban, systemd
infra/cloudflare/ Terraform (DNS, Origin CA, origin pulls, cache, WAF, rate limits, R2)
tests/            Unit (PHP), js (Node), smoke (end-to-end)
docs/             architecture · subscriptions & payments · roasting & fulfilment · operations · UX
```

## Docs

- [Architecture](docs/architecture.md)
- [Subscriptions, wholesale & payments](docs/subscriptions-and-payments.md)
- [Roasting, shipping & delivery](docs/roasting-and-fulfilment.md)
- [UX & conversion](docs/ux-conversion.md)
- [Operations: GoDaddy VPS, Cloudflare, security, performance, plugins](docs/operations.md)

## Honest notes

- **Renewal payments:** automatically charging saved cards needs a gateway integration that supports tokens. The renewal engine exposes the `ember_collect_renewal_payment` filter for one. Out of the box, wholesale renewals are invoiced automatically and retail renewals get a one-click pay link with dunning. For high-volume retail subscriptions, the usual production choice is WooCommerce Subscriptions with Stripe.
- **Configurable numbers:** roast loss (15%), shipping tiers, wholesale tiers and delivery capacity are all settings, and the values here are sensible defaults.
- **Local stack:** the PHP image is `wordpress:7-php8.3-fpm`, because current WooCommerce requires WordPress 7. The WP-CLI container shares the PHP container's database env (table prefix `ec_`) and runs with a 512 MB memory limit, set in `docker/cli/php-cli.ini`.
- **Plugin versions:** Composer uses `*` for WPackagist packages, and `composer.lock` pins exact versions on the first install.
