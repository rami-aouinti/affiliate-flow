# Target architecture and boundaries

Start with modular Symfony contexts and PostgreSQL. Extract tracking and import first. Every service owns its writes; no cross-context SQL joins after extraction. Shared infrastructure locally is acceptable; ownership is not shared.

```mermaid
flowchart TD
 A[Advertiser portal] --> G[Traefik API gateway]
 P[Publisher portal] --> G
 C[Comparison portal] --> G
 G --> K[Keycloak identity]
 G --> M[Merchant and campaign]
 G --> S[Search]
 G --> R[Reporting]
 V[Visitor] --> T[Tracking and redirect]
 T --> U[Approved merchant URL]
 I[Feed import] --> D[Catalog]
 D --> B[RabbitMQ]
 T --> B
 B --> S
 B --> F[Fraud]
 F --> B
 B --> L[Revenue ledger]
 L --> B
 B --> R
 B --> N[Notifications]
 B --> X[Billing and payout]
```

| Context | Owns | Interface / scaling |
|---|---|---|
| Identity | Users, roles, clients | Keycloak OIDC |
| Advertiser | Merchant profile, approved domains | REST |
| Publisher | Sites, credentials, permissions | REST |
| Integration | External connector configuration | Commands |
| Feed import | Jobs, checkpoints, raw snapshots | Async workers; extract AF-027 |
| Catalog | Canonical products and merchant offers | REST/events |
| Product matching | Identifier mappings, review decisions | Async |
| Pricing | Price and availability snapshots | Events |
| Search | Rebuildable Elasticsearch indexes | Query API |
| Campaign | Versioned rate policies and lifecycle | Commands |
| Tracking | Signed link metadata and immutable clicks | HTTP; extract AF-026 |
| Redirect | Approved URL resolution | Tracking boundary initially |
| Fraud | Versioned rules and decisions | Async |
| Revenue | Balances, settlements, accounting journal | Commands/events |
| Conversion | Attribution and postbacks | Signed HTTP/events |
| Billing | Invoices and corrections | Scheduled commands |
| Payment | Payout intent and PSP reconciliation | Sandbox only |
| Reporting | Derived aggregates | ClickHouse optional |
| Recommendation | Ranked eligible offers | Query |
| Notification | Alerts, delivery attempts | Async |
| Audit | Append-only administrative changes | Events |
| Administration | Policies and support workflows | Scoped REST |

Nuxt 4/Vuetify portals use API gateway and Keycloak. Public redirect remains independent of login and is not proxied through Nuxt. Internal calls use service credentials and least privilege. RabbitMQ delivers at least once; consumers deduplicate. PostgreSQL is authoritative for clicks and ledger; Redis/search/analytics are disposable projections.

## Sequence
```mermaid
sequenceDiagram
 participant V as Visitor
 participant T as Tracking
 participant DB as PostgreSQL
 participant B as RabbitMQ
 participant F as Fraud
 participant L as Revenue
 V->>T: GET signed link
 T->>DB: Commit click + outbox
 DB-->>T: Commit acknowledged
 T-->>V: 302 approved URL
 T->>B: Outbox relay
 B->>F: ClickRecorded
 F->>B: ClickValidated or rejected
 B->>L: Validated click
 L->>DB: Atomic budget + ledger + outbox
 L->>B: SettlementRecorded
```

Failure rules: if durable click write fails, return a documented error rather than acknowledge a billable click. Broker unavailable: outbox retries; projections lag. Cache unavailable: bounded fallback to authoritative store. No synchronous search, fraud or reporting call on redirect path.
