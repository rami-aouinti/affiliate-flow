# Architecture

## Bounded contexts and ownership

| Service | Owns | Interface |
|---|---|---|
| Merchant | Advertisers, campaign configuration | REST |
| Publisher | Accounts, API key lifecycle | REST |
| Catalog | Products and merchant offers | REST, OfferUpdated |
| Import | Feed jobs and adapters | Commands, events |
| Search | Rebuildable search index | REST, projections |
| Tracking | Signed links, immutable click records | HTTP redirect, events |
| Fraud | Click validation decisions | Events |
| Revenue | Campaign balances and publisher ledger | Commands, events |
| Reporting | Aggregated read models | REST, projections |

Each context owns its schema; no cross-service SQL joins. A single PostgreSQL instance may host separate databases locally. Start with a small number of deployable services, split only when boundaries and operational requirements justify it.

```mermaid
flowchart TD
 UI[Nuxt portals] --> GW[API gateway]
 GW --> Catalog
 GW --> Search
 GW --> Tracking
 GW --> Reporting
 Import --> Catalog
 Catalog --> MQ[RabbitMQ]
 MQ --> Search
 Tracking --> MQ
 MQ --> Fraud
 Fraud --> MQ
 MQ --> Revenue
 Revenue --> MQ
 MQ --> Reporting
 Revenue --> ES[(PostgreSQL event store)]
```

## Internal layering
Domain contains aggregates, invariants and domain events; Application contains commands, queries and handlers; Infrastructure implements persistence and transport; Presentation exposes HTTP. Dependencies point inward.

## Deployment
Local MVP: PHP 8.4 / Symfony 7.4, PostgreSQL, RabbitMQ. Optional profiles: Redis, Elasticsearch, Keycloak, observability and Nuxt. Production design: stateless replicas, readiness probes, redundant database and broker, backups, load tests. No production availability claim until measured.
