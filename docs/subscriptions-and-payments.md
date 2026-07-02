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

| Step | What happens |
|---|---|
| Apply | The `/wholesale` form asks for business name, type, weekly volume and resale certificate number. It's stored on the user, and staff are emailed. |
| Approve | In the user profile under "Wholesale account" (status and credit limit), or with `wp ember wholesale approve <user> --credit=2500`. Adds the `ec_wholesale` role and emails the customer. |
| Pricing | Discount off retail by **total pounds** in the order: 25% from the 5 lb minimum, 30% at 20 lb+, 35% at 50 lb+. A cart banner shows the next tier. Retail coupons are blocked. |
| Café packs | The 5 lb bags are hidden from retail shoppers and can't be bought by them; wholesale accounts see them. |
| Pay | **Invoice (Net 30)** gateway, below. |

### Net-terms gateway (`ember_net_terms`)

The gateway is available only when all of these hold:
- the account is approved
- there are no overdue invoices
- open invoices plus this order fit within the credit limit

When an order is paid this way:
- **Order handling:** it goes straight to *processing*, so it makes the next roast. The due date is set to the order date plus N days, moved to Monday if it falls on a weekend. An optional PO number is stored.
- **Reminders:** an email 3 days before the due date, then weekly once overdue (weekday 08:30 job).
- **Marking paid:** staff use **Order actions → Mark invoice paid** in wp-admin, which releases the credit.
- **Wholesale subscriptions** are invoiced automatically at each renewal.

## Retail payments

Stripe (cards, Apple Pay, Google Pay, saved cards) and PayPal Payments are installed with Composer. Stripe test keys are set from `.env` during provisioning. Cash on delivery is disabled.
