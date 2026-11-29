# Architecture decision records (proposed)

| ADR | Decision | Rationale and trade-off |
|---|---|---|
| 001 | Modular Symfony first; extract tracking/import | Less operational overhead; independent scaling later; strict boundaries required |
| 002 | PostgreSQL authoritative for clicks and ledger | Durable transactions; hot paths need pooling and tuning |
| 003 | RabbitMQ + transactional outbox/inbox | At-least-once delivery with deduplication; eventual consistency and relay lag |
| 004 | Event sourcing for campaign/revenue where useful | Audit/replay; schema evolution and concurrency complexity; not every context needs it |
| 005 | Elasticsearch and ClickHouse projections | Specialized search/analytics; rebuild and freshness handling required |
| 006 | Redis cache, never financial authority | Fast hot reads; invalidation and outage fallback required |
| 007 | Keycloak + Traefik | Central identity/routing; application still enforces ownership |
| 008 | Integer minor units, immutable journal | Accurate reconciliation; explicit rounding/currency policy |
| 009 | Sandbox payments and synthetic data | Safe educational demo; real PSP/legal requirements excluded |
| 010 | Optional Compose profiles, Helm later | Fit limited local hardware; local environment is not HA |
| 011 | OpenTelemetry and measured SLOs | Evidence-driven scaling; telemetry overhead and privacy |
| 012 | Versioned strategies and contracts | Extend business models safely; compatibility and replay tests required |
| 013 | No Kafka/Temporal by default | Avoid duplicate infrastructure; revisit only with documented streaming/workflow need |

Each ADR is proposed until validated during implementation. Record date, owner, alternatives, consequences and evidence when accepted or superseded.
