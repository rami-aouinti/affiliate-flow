# Target architecture — AffiliateFlow
Status: accepted design, incremental migration started 2026-11-29. The legacy Symfony application remains authoritative until each cutover is validated. This is an independent educational platform, not a description of Yadore's internal architecture.

## Principles
Monorepo, independent deployables, bounded contexts, database ownership, asynchronous integration, explicit versioned contracts, least privilege and observable failures. No shared domain entities or cross-service SQL joins. A single physical PostgreSQL instance may host separate databases and roles locally. Use optional Compose profiles and start only necessary services on the 4 GiB WSL environment.

| Context | Owns | Interface | Storage |
|---|---|---|---|
| Merchant | Advertiser identity/profile | REST, MerchantRegistered | PostgreSQL |
| Publisher | Publisher identity/API keys | REST, PublisherRegistered | PostgreSQL |
| Catalog | Offers, price history | REST, OfferCreated/Updated | PostgreSQL |
| Feed Import | Feed sources/jobs | REST, commands | PostgreSQL, RustFS |
| Search | Search projection | REST, catalog events | PostgreSQL, optional Elasticsearch |
| Tracking | Signed links, click records | Redirect, ClickRecorded | PostgreSQL |
| Fraud | Assessment and policy | Commands, ClickValidated/Rejected | PostgreSQL, optional Redis |
| Revenue | Campaigns, funds, settlement ledger | Commands, ClickSettled | PostgreSQL event store |
| Reporting | Read models, exports | REST, event subscriptions | PostgreSQL, ClickHouse |
| Conversion | CPA/CPS/CPL conversions | REST, ConversionRecorded | PostgreSQL |
| Webhook | Endpoint secrets, delivery attempts | REST, settlement events | PostgreSQL |
| Notification | Tenant notification delivery | Events, SSE | Mercure, durable outbox |
| Workflow | Durable orchestration | Temporal tasks and activities | Temporal |

```mermaid
flowchart TD
 UI[Nuxt BFF] --> GW[Traefik Gateway]
 GW --> M[Merchant]
 GW --> P[Publisher]
 GW --> S[Search]
 GW --> T[Tracking]
 GW --> R[Revenue]
 GW --> RP[Reporting]
 K[Keycloak] -. identity .-> GW
 I[Feed Import] --> C[Catalog]
 C --> MQ[RabbitMQ]
 MQ --> S
 T --> MQ
 MQ --> W[Temporal Workflow]
 W --> F[Fraud]
 W --> R
 R --> MQ
 MQ --> RP
 MQ --> WH[Webhook]
 MQ --> N[Notification]
 CV[Conversion] --> MQ
 N --> ME[Mercure]
 RP --> CH[ClickHouse]
 S --> ES[Elasticsearch]
 I --> FS[RustFS]
```

## Contracts and trust
Public REST via gateway/BFF, internal REST initially (gRPC only where justified), RabbitMQ fan-out with separate queue per consumer. JWT issuer/audience/scopes and tenant binding must be checked at the receiving boundary. Temporary internal shared secret for Search shadow comparison only; never route internal endpoints publicly. Production: workload identity/mTLS or scoped service credentials, TLS, broker ACLs, secret management.
Versioned events retain immutable event IDs; per-aggregate version handles stale updates. Consumer inbox and local transaction precede ACK. Outbox publisher confirms; at-least-once, never claim exactly-once transport. Replay must not trigger financial side effects. Money in integer minor units. Revenue owns atomic budget check and settlement; downstream consumers may lag. No distributed transaction or cross-service FK. Temporal coordinates steps but does not replace the ledger.

## Technical shared package
packages/affiliate-core-bundle: technical-only event identifiers, envelope validation, health, correlation, security, messaging and observability over time. Do not share domain aggregates, persistence entities or database credentials. Version and test the package before extraction. Initial package is a plain Composer library; Symfony bundle registration is not yet needed.

## Deployment and reliability
Separate Docker images, independent CI and migration commands; one gateway with explicit routes. Per-service readiness, liveness, resource limits, HPA where measurements justify it. PostgreSQL backups, RabbitMQ durable queues, tracing context and metrics. Local single-node profiles do not establish production HA. Service extraction includes contract, security, replay, reconciliation, failure and rollback tests.
