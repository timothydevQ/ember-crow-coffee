# Ember & Crow Coffee Roasters

[![CI](https://github.com/timothydevQ/ember-crow-coffee/actions/workflows/ci.yml/badge.svg)](https://github.com/timothydevQ/ember-crow-coffee/actions/workflows/ci.yml)

An online store for a small-batch coffee roaster, built on WordPress, WooCommerce and Elementor. Coffee is roasted to order twice a week. The store sells single bags and subscriptions to retail customers, sells wholesale on invoice to cafés, and plans each roast from the orders that come in. Ember & Crow is a fictional business; everything else is built as it would be for a production store, from the theme to the server it runs on.

![Ember & Crow homepage](docs/screenshots/home.jpg)

## Features

**Storefront**
- Custom child theme of Hello Elementor with its own header, footer, homepage and design tokens
- Size and grind chosen with buttons that stay in sync with WooCommerce variations
- Product pages with tasting notes, a roast scale, a cups-per-bag estimate and a brew guide tab
- A live countdown to the next roast's order cutoff, computed in the browser so pages stay cacheable
- Brew calculator for six brew methods, available as a shortcode and an Elementor widget

**Subscriptions**
- Subscribe & Save on any coffee, delivered every 1 to 4 weeks at a configurable discount
- Customers can skip, pause, change grind or frequency, or cancel from their account. Cancelling offers skip and pause first.
- Reminder emails before each renewal, with signed one-click skip and pause links that expire
- Hourly renewal runs through Action Scheduler, with dunning and pay links when a payment fails

**Roasting and fulfilment**
- Every order is stamped with the roast it will be part of, based on roast days and the order cutoff
- Admin Roast Planner: what to roast on a given day, the green coffee to weigh after roast loss, batch counts and grinds
- Weight-based shipping rates, plus local van delivery with time slots and capacity limits

**Wholesale**
- Application and approval flow for café and office accounts
- Tiered pricing by monthly volume
- A Net-30 invoice payment method with credit limits, and orders blocked while invoices are overdue

**Hosting and operations**
- Ubuntu VPS running nginx, PHP-FPM, MariaDB and Redis, behind Cloudflare
- Zero-downtime deploys with symlinked releases and instant rollback
- Terraform for Cloudflare: DNS, Origin CA certificate, authenticated origin pulls, cache rules, WAF and R2 backups
- Origin firewall open only to Cloudflare. fail2ban bans repeat offenders at the Cloudflare edge.
- Two cache layers (Cloudflare and nginx FastCGI), OPcache, and Redis object cache

## Demo

Choosing a size and grind, switching to a subscription every 4 weeks, and checking the cart:

![Choosing a size, grind and subscription, then adding to the bag](docs/screenshots/demo-subscribe.gif)

| Brew calculator | Mobile |
|---|---|
| ![The brew calculator updating the water as the method and dose change](docs/screenshots/demo-brew-calculator.gif) | ![Opening the menu, filtering the shop and opening a coffee on a phone](docs/screenshots/demo-mobile.gif) |

## Screenshots

| Shop | Product | Brew guide |
|---|---|---|
| ![Shop](docs/screenshots/shop.jpg) | ![Product](docs/screenshots/product.jpg) | ![Brew guide](docs/screenshots/brew-guide.jpg) |

| Cart | Checkout | Wholesale |
|---|---|---|
| ![Cart with a subscription and a kettle](docs/screenshots/cart.jpg) | ![Checkout](docs/screenshots/checkout.jpg) | ![Wholesale](docs/screenshots/wholesale.jpg) |

| Mobile home | Mobile shop | Mobile product |
|---|---|---|
| ![Mobile home](docs/screenshots/mobile-home.jpg) | ![Mobile shop](docs/screenshots/mobile-shop.jpg) | ![Mobile product](docs/screenshots/mobile-product.jpg) |

The Roast Planner in WP admin, showing nine demo orders:

![Roast Planner admin page](docs/screenshots/admin-roast-planner.jpg)

There is also a [full-length screenshot of the homepage](docs/screenshots/home-full.jpg). Product photos are stock images from Pexels and do not show the actual products; see [credits](scripts/catalog/images/CREDITS.md).

## Design

- **Colour:** white pages and near-black text, with one brand colour, cobalt `#1e3ccf`, and navy `#0f1a3a` for the announcement bar and footer. All text meets WCAG AA contrast.
- **Type:** Archivo, self-hosted, set in sentence case, with tabular figures for prices.
- **Content:** tasting notes read as a sentence, roast level is a five-step scale, and the homepage timeline of a roast week is built from the store's real roast days and cutoff.

## Tech stack

| Layer | Technology |
|---|---|
| Application | WordPress, WooCommerce, Elementor, PHP 8.1+ |
| Custom code | `ember-core` plugin, `ember-elementor` child theme, esbuild |
| Data | MariaDB (3 custom tables), Redis object cache |
| Hosting | Ubuntu VPS, nginx, PHP-FPM, Cloudflare (Terraform) |
| Payments | Stripe, PayPal, custom Net-30 invoice gateway |
| Testing | PHPUnit, Node test runner, shell smoke tests, GitHub Actions |

## Getting started

Requires Docker, Composer, Node.js and make.

```bash
cp .env.example .env        # set ADMIN_PASSWORD
make up                     # composer install, then nginx, PHP-FPM, MariaDB, Redis and Mailpit
make assets                 # build theme CSS and JS
make provision              # install WordPress, activate plugins, seed the catalog, pages, menus and zones
```

The store runs at http://localhost:8095 and Mailpit at http://localhost:8027.

Useful commands:

```bash
make roast-plan                                       # roast plan for the next roast day
make renewals                                         # run due subscription renewals now
make wp ARGS="ember wholesale approve cafe@example.com --credit=2500"
make wp ARGS="ember deliveries --date=2026-12-08"     # delivery run sheet for a day
```

## Testing

```bash
make test                                   # PHPUnit
node --test tests/js/*.test.mjs             # countdown matches the PHP roast schedule
bash tests/smoke/storefront.sh http://localhost:8095
```

GitHub Actions runs on every push and pull request:

- **PHP:** syntax lint, WordPress coding standards and PHPUnit on PHP 8.1 and 8.3
- **Front end:** JavaScript tests, production build and bundle size budgets
- **Infrastructure:** Terraform format and validation, shellcheck, and an nginx config test
- **End to end:** provisions the Docker stack and runs the smoke tests against it

## Project structure

```
wp-content/plugins/ember-core/     business logic: roasting, subscriptions, wholesale, delivery, shipping, security
wp-content/themes/ember-elementor/ child theme, templates, Elementor widgets, front-end assets
scripts/                           provisioning and catalog seeding
infra/vps/                         server provisioning, deploys, backups, nginx, fail2ban, systemd
infra/cloudflare/                  Terraform for Cloudflare
docker/                            local development stack
tests/                             PHPUnit, JavaScript and smoke tests
docs/                              architecture and operations guides
```

## Documentation

- [Architecture](docs/architecture.md)
- [Subscriptions, wholesale and payments](docs/subscriptions-and-payments.md)
- [Roasting, shipping and delivery](docs/roasting-and-fulfilment.md)
- [UX and conversion](docs/ux-conversion.md)
- [Operations: hosting, Cloudflare, security and performance](docs/operations.md)

## Known limitations

- **Automatic card renewals** need a payment gateway that supports saved-card tokens. The renewal engine exposes the `ember_collect_renewal_payment` filter for one. Without it, wholesale renewals are invoiced and retail renewals receive a pay link. A high-volume store would normally use WooCommerce Subscriptions with Stripe.
- **Business figures** such as roast loss (15%), shipping rates, wholesale tiers and delivery capacity are settings with sample defaults.
- **No payment gateway is configured locally**, so checkout can be viewed but not completed without adding test keys.

## Related projects

- [Harbor Commerce](https://github.com/timothydevQ/harbor-commerce)
- [Rootbound Plant Co.](https://github.com/timothydevQ/rootbound-plant-co)
