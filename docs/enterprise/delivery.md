# Implementation and acceptance plan

All new work is planned. See [roadmap](../roadmap.md) and GitHub issues for exact scope and dependencies. Keep master-compatible incremental commits, migrations and rollback plans.

## Phases
1. AF-009–012: complete portal, auth, resilience, telemetry and MVP demo validation.
2. AF-013–018: Elasticsearch, Redis, scheduled feeds, incremental import, matching, comparison.
3. AF-019–025: advertiser/publisher self-service, widgets, dynamic CPC, conversion models, billing, sandbox payout.
4. AF-026–035: service extraction, advanced fraud, analytics, tracing, benchmarks, Kubernetes, disaster recovery, recommendations and docs.

## Definition of done
Each issue has acceptance evidence, unit tests for business rules, integration tests against real local dependencies where appropriate, functional authorization tests, migrations, API/event contracts, documentation, metrics and a passing CI check. No issue is closed solely because design documentation exists. Use PHPUnit, PHPStan, PHP CS Fixer, dependency checks and E2E Playwright when UI exists. Add architecture boundary tests with Deptrac if justified.

## Acceptance matrix
| Scenario | Expected |
|---|---|
| Import duplicate feed | No duplicate offers or price observations |
| Failed partial feed | Existing unseen offers retained |
| Match conflicting product | Review required |
| Replay stale catalog event | Newer search version unchanged |
| Unauthorized publisher | Cannot access foreign site or earnings |
| Tampered or expired link | No redirect to unapproved destination |
| Broker offline | Durable click remains in outbox |
| Duplicate click event | One settlement per click/business model |
| Concurrent final-budget clicks | No negative balance |
| Duplicate conversion/refund | One financial effect per component |
| Duplicate payout callback | No double payment |
| Analytics replay | Ledger totals unchanged |
| Worker restart | Checkpoint recovery and idempotency |
| Replica failure | Measure accepted-click durability |
| Restore backup | Reconciliation and documented RPO/RTO |

## Interview demo
Show merchant feed configuration, normalized product, search results, publisher link, redirect, asynchronous fraud/revenue flow, ledger and dashboard. Then demonstrate duplicate delivery and exhausted budget. Explain modular boundaries, outbox/inbox, CQRS/event sourcing, API security, scaling and why optional components are not mandatory. Only present implemented and tested functionality as completed.
