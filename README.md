# AffiliateFlow

An independent educational affiliate marketing platform for product discovery, click tracking and CPC settlement. Not affiliated with any commercial platform.

**Status:** local infrastructure validated; partner and campaign foundation implemented; authenticated API validation pending.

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
- [Partner demo and authentication](docs/af-002.md)
- [Partners OpenAPI](docs/openapi/partners.yaml)
- [Reliability and security](docs/reliability.md)
- [Development roadmap](docs/roadmap.md)

## Development
```bash
git clone -b master https://github.com/rami-aouinti/affiliate-flow.git
cd affiliate-flow
```
Local infrastructure (AF-001): PHP, PostgreSQL and RabbitMQ. See [local development](docs/local-development.md).

```bash
docker compose up -d --build --wait
curl -fsS http://localhost:8080/health/ready
docker compose exec -T api php bin/console app:migrate
docker compose exec -T api composer quality
```

## MVP acceptance scenario
Import a demo offer, search it, create a tracking link, persist a click and redirect, validate the click, charge the campaign once, credit the publisher once, and update a reporting projection. Verify duplicate delivery, insufficient budget, and projection replay.

All merchants, budgets and clicks in the demo are synthetic. No real payouts or external tracking integrations are included in the MVP.
