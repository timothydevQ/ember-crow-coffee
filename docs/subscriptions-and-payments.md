# Subscriptions, wholesale & payments

## Subscribe & Save

**On the product page,** the customer chooses *One-time* or *Subscribe & save 10%*, and a frequency of every 1–4 weeks. Subscribing comes with:
- free shipping
- the yearly saving shown up front (for example, "Every 2 weeks saves about $204 a year")
- an account required at checkout, so the customer can manage the subscription later

**Lifecycle:**

```
checkout ─▶ subscription row (next_renewal = first roast day ≥ order roast + N weeks)
   │
   ├─ 3 days before: reminder email  [Skip this delivery] [Pause 4 weeks] [Change grind/frequency]
   │                                   └─ signed, expiring, single-purpose links (confirm page → POST)
   ├─ renewal day (hourly job): claim row → create renewal order (subscriber price, free shipping,
   │     same grind, stamped with the roast date) → collect payment:
   │        ember_collect_renewal_payment filter
   │          ├─ wholesale account within credit → invoice (Net 30)         → renewed
   │          ├─ gateway integration charges saved token → true             → renewed
   │          └─ otherwise → order pending + "pay for this delivery" email  → past_due
   └─ past_due: retry/remind at +1, +3, +7 days (Dunning) → paid → active · exhausted → cancelled
```

**My Account → Coffee subscriptions** lets the customer:
- skip the next delivery
- pause for 4 weeks, or resume
- change grind or frequency
- cancel (with a reason, and the skip and pause options offered first)

Every action is nonce-protected and checked against the owner, then logged to `ec_sub_events` with who did it.

**Why renewals land on roast days:** every subscription bag is roasted for that order, never pulled from shelf stock, and the Roast Planner already includes upcoming renewals.

### Payment collection, honestly

Charging a saved card off-session needs a gateway that supports payment tokens. WooCommerce Subscriptions with Stripe is the standard production setup. This project keeps the engine gateway-neutral: a small adapter can hook `ember_collect_renewal_payment`, call the gateway with the customer's token and return true or false, and dunning handles the rest. Without an adapter, customers pay renewals through a one-click link. That's PCI-safe and works with every gateway.

## Wholesale (B2B)

