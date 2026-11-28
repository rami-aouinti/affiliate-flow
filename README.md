# AffiliateFlow

An independent educational affiliate marketing platform for product discovery, click tracking and CPC settlement. Not affiliated with any commercial platform.

**Status:** architecture and backlog initialization; application implementation is planned.

## Business flow
Advertisers publish offers and fund campaigns. Publishers query offers and display tracking links. A visitor clicks, is redirected to the merchant, and a valid click may earn publisher revenue without requiring a purchase.

## Architecture
```mermaid
flowchart LR
 A[Advertiser] --> I[Import / Catalog]
 I --> B[Event bus]
 B --> S[Search projection]
 P[Publisher] --> S
 V[Visitor] --> T[Tracking]
 T --> M[Merchant website]
 T --> B
 B --> F[Fraud validation]
 F --> R[Revenue / ledger]
 R --> B
 B --> D[Reporting projection]
 P --> D
```

## Target stack
PHP 8.4, Symfony 7.4 LTS, Doctrine, PostgreSQL, Symfony Messenger, RabbitMQ, Redis, Elasticsearch, Traefik, Keycloak, Nuxt 4, Vuetify, Docker Compose, GitHub Actions, PHPUnit, PHPStan, Prometheus and Grafana. Optional components will be introduced incrementally.

## Documentation
- [Architecture](docs/architecture.md)
- [Business domain](docs/business-domain.md)
- [Event sourcing and CQRS](docs/event-sourcing.md)
- [API contracts](docs/api.md)
- [Reliability and security](docs/reliability.md)
- [Development roadmap](docs/roadmap.md)

## Development
```bash
git clone https://github.com/rami-aouinti/affiliate-flow.git
cd affiliate-flow
```
Runtime setup will be added in the infrastructure milestone. Start with PHP, PostgreSQL and RabbitMQ; add optional services through Compose profiles.

## MVP acceptance scenario
Import a demo offer, search it, create a tracking link, persist a click and redirect, validate the click, charge the campaign once, credit the publisher once, and update a reporting projection. Verify duplicate delivery, insufficient budget, and projection replay.

All merchants, budgets and clicks in the demo are synthetic. No real payouts or external tracking integrations are included in the MVP.
