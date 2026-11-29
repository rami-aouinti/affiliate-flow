# AffiliateFlow

Independent educational affiliate marketing platform for product discovery, click tracking and settlement. Not affiliated with any commercial platform.

## Status
Existing MVP implementation and local validation are tracked by AF-001–AF-012. Consult CI and acceptance evidence for actual status. Enterprise AF-013–AF-035 is planned; documentation is a target design, not proof of implementation.

## Business flow
Advertisers fund campaigns and provide offers. Publishers discover offers and display tracking links. Visitors are redirected to merchants. Valid CPC clicks earn publisher revenue without requiring a sale. Future models include CPA, CPS, CPL, CPM and hybrid commissions.

## Microservices migration (started)
- [Target architecture and ownership](docs/microservices/architecture.md)
- [Phased migration and acceptance gates](docs/microservices/migration-plan.md)
- [First isolated Search shadow service](docs/microservices/search-shadow.md)
- [Search live RabbitMQ integration](docs/microservices/search-live.md)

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
PHP 8.4, Symfony 7.4 LTS, Doctrine, PostgreSQL, Messenger, RabbitMQ, RoadRunner, Redis, Elasticsearch, Traefik, Keycloak, Nuxt 4, Vuetify, Docker Compose, GitHub Actions, PHPUnit, PHPStan, Prometheus and Grafana. Optional enterprise components: ClickHouse, S3-compatible storage, OpenTelemetry, Loki, Tempo, k6, Kubernetes and Helm.

## Documentation
- [Architecture](docs/architecture.md)
- [Business domain](docs/business-domain.md)
- [Event sourcing and CQRS](docs/event-sourcing.md)
- [API contracts](docs/api.md)
- [Partner demo and authentication](docs/af-002.md)
- [Partners OpenAPI](docs/openapi/partners.yaml)
- [Reliability and security](docs/reliability.md)
- [Local development](docs/local-development.md)
- [Roadmap and issues](docs/roadmap.md)
- [Enterprise design and implementation guide](docs/enterprise/README.md)

## Development
```bash
git clone -b master https://github.com/rami-aouinti/affiliate-flow.git
cd affiliate-flow
docker compose up -d --build --wait
curl -fsS http://localhost:8080/health/ready
docker compose exec -T api php bin/console app:migrate
docker compose exec -T api composer quality
```
Existing commands are retained from the previous README; consult local development documentation and CI for validation. Keep optional components off unless required.

## MVP acceptance
Import a synthetic offer, search it, create a signed link, persist a click and redirect, validate the click, charge the campaign once, credit the publisher once, and update reports. Test duplicates, exhausted budgets and replay. No real payouts or external tracking integrations in the MVP. Never generate synthetic traffic against real advertisers.

## Interactive demo
- [Swagger and end-to-end runbook](docs/demo-runbook.md)
- [Unified OpenAPI specification](docs/openapi/platform.yaml)
- [Frontend workspace](docs/frontend-workspace.md)
- [Elasticsearch](docs/elasticsearch.md)
- [Product comparison](docs/product-comparison.md)
- [Fraud engine](docs/fraud-engine.md)
- [JWKS resilience](docs/jwks-resilience.md)
