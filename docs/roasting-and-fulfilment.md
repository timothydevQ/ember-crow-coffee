# Roasting, shipping & delivery

## Roast calendar (`RoastSchedule`)

- Roasts happen on **Monday and Thursday**. These are settings, along with closed dates.
- An order makes a roast if it's placed **before 8 pm the night before**. Orders placed on a roast day go into the next roast.
- Each order is stamped `_ec_roast_date`. The date appears in the order emails, in My Account (with a freshness label) and as an admin column.
- **Freshness labels:**
  - **Resting** (days 0–3): de-gassing; good for filter, best for espresso after day 5.
  - **Peak** (days 4–21).
  - **Good** (days 22–35).
  - **Past peak** (after day 35).

## Roast Planner (WooCommerce → Roast Planner · `wp ember roast-plan`)

For a roast date, the planner combines two sources:
- paid orders stamped for that roast
- active subscriptions renewing that day

For each coffee it then shows:

| Column | Meaning |
|---|---|
| Bags | Units to pack |
| Roasted (g) | Bag weights + 3% buffer (cupping, spillage, café use) |
| Green to weigh (g) | Roasted ÷ (1 − 15% roast loss) |
| Batches | Green ÷ roaster capacity (5 kg) |
| Grind | e.g. "8× Whole bean, 3× Drip, 1× Espresso" |

The page is printable for the roastery floor.

## Shipping (`ember_weight_rate`)

Coffee is small and dense, so the shipping tier is set by weight, not box size:

