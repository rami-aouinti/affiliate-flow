# Business domain

Advertisers fund CPC campaigns and provide offers. Publishers expose offers to visitors through a search API and tracking links. A click is recorded and redirects the visitor to the merchant. A purchase is not required for a valid CPC reward.

## Example
Synthetic campaign: EUR 1000 budget, EUR 0.30 charge per valid click, EUR 0.20 publisher credit, EUR 0.10 platform gross share. Store monetary amounts as integer minor units with currency, never floating point. No actual payments in MVP.

## Invariants
- A click ID identifies one recorded visit, not all visits to one offer.
- Only a validated click can be charged.
- A click may be settled at most once.
- Campaign balance cannot go below zero; insufficient funds produces a rejected settlement.
- Charge equals publisher credit plus platform share.
- Record rates and currency at the applicable business decision; changes cannot silently rewrite history.
- Only authorized publishers can create links; redirect targets must be approved merchant URLs.
- Reports distinguish recorded, validated, rejected and settled clicks.

## Lifecycle
Campaign: draft → active → paused/closed.
Click: recorded → validated/rejected → settled/unfunded.
Offer: imported → active → expired.

Use synthetic fixtures and never send artificial traffic to real advertisers.
