# UX & conversion

A coffee shop earns its money on **the second, fifth and twentieth bag**. The UX is built to win the first purchase and then make staying effortless.

## Journey

| Stage | Customer question | What the store does |
|---|---|---|
| Discover | "What will this taste like?" | Tasting-note chips and origin with roast level on every card. Shop nav by *Single origin*, *Blends & espresso*, *Brew gear*, *Brew guide*. |
| Evaluate | "Is it fresh? Will I like it?" | "Roasted to order — roasted Thursday, shipped the same afternoon". A roast meter (1–5). A cups-per-bag line for the coffee's best brew method. "The coffee" tab with origin facts. |
| Decide | "Which size and grind?" | Big buttons, not dropdowns. Whole bean and 12 oz are preselected, so one click adds to the cart. |
| Commit | "Should I subscribe?" | Subscribe & save 10% with free shipping and the yearly saving spelled out. Skip, pause and cancel anytime, stated before purchase. |
| Urgency (honest) | "When will it arrive?" | Live countdown to the next roast cutoff in the site bar and on landing pages. It's computed from the real schedule, never a fake timer. |
| Brew | "How do I make it taste right?" | Brew guide tab with a ratio calculator preset to this coffee's best method. Also a standalone `/brew-guide` page, which brings in search traffic. |
| Stay | "I have too much coffee." | Reminder emails 3 days before each roast with **one-click Skip / Pause**. The My Account cancel flow offers skip and pause first and records the reason. |
| Pay problems | "My card expired." | Dunning: friendly pay-link emails at +1, +3 and +7 days before cancelling. |

## Metrics to watch

| Metric | Why |
|---|---|
| Subscription take rate on coffee product pages | The main revenue lever (`subscription_started` event) |
| Skip and pause vs. cancel | Skips mean a working subscription; cancels mean a problem |
| Cancellation reasons | Price, volume or taste, each with a different fix |
| Renewal pay-link conversion | Dunning health |
| Wholesale tier distribution | Are cafés close to the next tier? Use the banner copy to nudge them |

## Analytics

Events go to **Cloudflare Zaraz** when it's enabled: GA4 and other tags run at Cloudflare's edge, so they add no JavaScript to the page. If Zaraz isn't on, events fall back to a `dataLayer` for GTM.

- **E-commerce events:** `view_item`, `begin_checkout`, `purchase`.
- **Subscription event:** `subscription_started` with the interval.

## Accessibility

- Option buttons use `aria-pressed`, and the native `<select>` stays in place.
- The roast meter has a text label (`role="img"` + `aria-label`).
- Delivery slots are real radio inputs, styled.
- Inputs use 16px text and touch targets are at least 44px.
- Reduced-motion preferences are respected.
