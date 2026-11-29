# AffiliateFlow Enterprise — target design

Status: proposed, incremental extension of the existing MVP. The 23 new features are tracked as AF-013–AF-035. Existing AF-001–AF-012 are retained. The architecture is independent of any commercial platform.

## Guide
- [Architecture and service ownership](architecture.md)
- [Business and portals](business.md)
- [Catalog, import, search and recommendations](catalog.md)
- [API and event contracts](contracts.md)
- [Security and privacy](security.md)
- [Reliability, deployment and observability](operations.md)
- [Implementation and acceptance plan](delivery.md)
- [Architecture decision records](decisions.md)
- [Full roadmap](../roadmap.md)

## Product goals
Enable self-service advertisers and publishers, reliable product ingestion, discovery, safe redirect, auditable commissions and reproducible reporting. Keep the click path fast and durable. Introduce independent deployables only where scaling, availability or ownership requires them.

## Non-goals
Real money movement, real advertiser traffic, unrestricted scraping, unverified production availability claims and mandatory deployment of every optional component are out of scope. Use synthetic data, sandbox payments and documented measurements.

## End-to-end demo
1. Advertiser registers a merchant, configures a feed and funds a campaign.
2. Scheduler imports offers, normalizes products and updates search.
3. Publisher verifies a site and generates an approved tracking link.
4. Visitor clicks; tracking commits click and outbox atomically before HTTP redirect.
5. Fraud validator emits a decision; revenue reserves/charges budget and credits ledger once.
6. Reports, notifications and invoice drafts reflect settlement.
7. Replay duplicates, run out of funds, stop the broker, restart workers and reconcile.
