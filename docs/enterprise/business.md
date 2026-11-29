# Business requirements and portals

## Actors and permissions
Advertiser manages own merchant, campaigns, budget, feeds, invoices and statistics. Publisher manages own verified websites, links, API keys, widgets, earnings, and payout requests. Administrator reviews fraud, disputes, matching conflicts and audited policy changes. Visitor searches and follows approved links without an account. Service accounts have narrowly scoped machine permissions.

## Lifecycle
Merchant: pending -> verified -> active -> suspended.
Campaign: draft -> funded -> active -> paused/exhausted -> closed.
Feed job: queued -> running -> completed/partial/failed -> retried.
Offer: imported -> active -> expired/disabled.
Click: recorded -> validated/rejected -> settled/unfunded.
Conversion: received -> attributed/rejected -> settled/reversed.
Invoice: draft -> issued -> credited; never rewrite issued invoice.
Payout: requested -> approved -> submitted -> paid/failed -> reconciled.

## Commission strategies (AF-022–023)
| Model | Trigger | Example |
|---|---|---|
| CPC | Valid click | EUR 0.30 |
| CPA | Approved action | EUR 10 |
| CPS | Eligible sale | 5% of net eligible amount |
| CPL | Approved lead | EUR 3 |
| CPM | Valid impression | EUR 4 per 1,000 |
| Hybrid | Explicit combination | CPC + CPS |

Use CommissionStrategyInterface with immutable policy versions, currency, rounding rule and attribution window. CPM uses integer/rational accumulation; round at declared settlement boundary. Hybrid uses separate component keys and explicitly configured stacking. Store amounts in minor units; do not use floats. Snapshot applicable policy at event time. Duplicate events cannot create duplicate charges. Use row locks or optimistic aggregate versions to atomically enforce remaining funds and daily/monthly caps. Define UTC storage and campaign timezone for period boundaries.

Example: 30 cents advertiser debit, 20 cents publisher credit, 10 cents platform share; journal balances. Unfunded clicks are recorded but not charged. Refunds post compensating entries; never mutate historical journal entries. Reconcile invoices and payouts to journal. Use synthetic payment provider with idempotent callbacks; no real funds.

## Advertiser portal (AF-019)
Screens: onboarding/domain verification, campaign editor, CPC rules, daily/monthly caps, feed setup/test and import history, product validation, budget alerts, analytics, invoices. Reject invalid currencies and foreign tenant IDs. Audit rate changes.

## Publisher portal (AF-020–021)
Screens: website verification, searchable eligible offers, link generator, embeddable widgets, scoped API credentials with rotation/revocation, webhook subscriptions, earnings, payout history. Widgets sanitize text and link only to signed tracking routes. Outbound webhooks are signed with timestamp and delivery ID, retried with bounded backoff.

## Comparison portal (AF-018)
Search, category/brand/price filters, product detail, multiple merchant offers, price history and opt-in price alerts. Only show current active offers; distinguish sponsored placement. Use synthetic merchants.

## Reporting
Recorded, validated, rejected, unfunded, settled clicks and conversions are distinct metrics. CTR = clicks / impressions where impressions exist; EPC = publisher earnings / valid clicks; conversion rate uses defined eligible denominator. Empty denominator returns null. Reports state timezone, currency and freshness. Do not mix currencies without explicit conversion policy.
