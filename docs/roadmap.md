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
