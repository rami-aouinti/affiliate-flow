# Roadmap

All features are planned. GitHub Issues track implementation; close only after acceptance tests pass.

| ID | Priority | Feature |
|---|---|---|
| AF-001 | P0 | Local infrastructure and CI |
| AF-002 | P0 | Merchant campaigns and publisher identity |
| AF-003 | P0 | Catalog and feed import |
| AF-004 | P0 | Search read model |
| AF-005 | P0 | Durable tracking and safe redirect |
| AF-006 | P0 | Event store and campaign aggregate |
| AF-007 | P0 | Fraud validation and settlement ledger |
| AF-008 | P0 | Reporting projections and replay |
| AF-009 | P1 | Nuxt portals and comparison demo |
| AF-010 | P1 | Security and resilience |
| AF-011 | P1 | Observability and scaling exercises |
| AF-012 | P1 | End-to-end demo and interview documentation |

MVP: one synthetic offer, one publisher, one campaign, one click, one settlement and one report. Test duplicates and exhausted budget. Start with SQL search if necessary; Elasticsearch is an incremental upgrade. Keep optional containers off by default.

## Enterprise expansion
All entries below are planned; issues contain dependencies and acceptance criteria. See [enterprise design](enterprise/README.md).

| ID | Priority | Feature |
|---|---|---|
| [AF-013](https://github.com/rami-aouinti/affiliate-flow/issues/13) | P1 | Elasticsearch and advanced search |
| [AF-014](https://github.com/rami-aouinti/affiliate-flow/issues/14) | P1 | Redis caching and rate limiting |
| [AF-015](https://github.com/rami-aouinti/affiliate-flow/issues/15) | P1 | Scheduled feed import and connectors |
| [AF-016](https://github.com/rami-aouinti/affiliate-flow/issues/16) | P1 | Incremental and large-scale feed import |
| [AF-017](https://github.com/rami-aouinti/affiliate-flow/issues/17) | P1 | Product matching and deduplication |
| [AF-018](https://github.com/rami-aouinti/affiliate-flow/issues/18) | P1 | Price history and comparison portal |
| [AF-019](https://github.com/rami-aouinti/affiliate-flow/issues/19) | P1 | Advertiser self-service portal |
| [AF-020](https://github.com/rami-aouinti/affiliate-flow/issues/20) | P1 | Publisher self-service portal |
| [AF-021](https://github.com/rami-aouinti/affiliate-flow/issues/21) | P2 | Embeddable product widgets and public API |
| [AF-022](https://github.com/rami-aouinti/affiliate-flow/issues/22) | P1 | Dynamic CPC and campaign budget controls |
| [AF-023](https://github.com/rami-aouinti/affiliate-flow/issues/23) | P2 | CPA CPS CPL CPM and conversion attribution |
| [AF-024](https://github.com/rami-aouinti/affiliate-flow/issues/24) | P2 | Billing and invoice management |
| [AF-025](https://github.com/rami-aouinti/affiliate-flow/issues/25) | P2 | Publisher payouts in sandbox |
| [AF-026](https://github.com/rami-aouinti/affiliate-flow/issues/26) | P2 | Extract tracking and redirect microservice |
| [AF-027](https://github.com/rami-aouinti/affiliate-flow/issues/27) | P2 | Extract feed import microservice |
| [AF-028](https://github.com/rami-aouinti/affiliate-flow/issues/28) | P2 | Advanced fraud detection |
| [AF-029](https://github.com/rami-aouinti/affiliate-flow/issues/29) | P2 | ClickHouse analytics and reporting |
| [AF-030](https://github.com/rami-aouinti/affiliate-flow/issues/30) | P2 | Distributed tracing and observability |
| [AF-031](https://github.com/rami-aouinti/affiliate-flow/issues/31) | P2 | k6 performance and resilience testing |
| [AF-032](https://github.com/rami-aouinti/affiliate-flow/issues/32) | P3 | Kubernetes and Helm deployment |
| [AF-033](https://github.com/rami-aouinti/affiliate-flow/issues/33) | P3 | Disaster recovery and backup restore |
| [AF-034](https://github.com/rami-aouinti/affiliate-flow/issues/34) | P3 | Product recommendation engine |
| [AF-035](https://github.com/rami-aouinti/affiliate-flow/issues/35) | P2 | Enterprise architecture and developer documentation |
