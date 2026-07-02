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

