# Strangler Fig migration plan
Never remove the legacy route or table before parity, ownership and rollback gates pass. Keep master deployable. New business models are deferred until relevant ownership boundaries are established.

| Phase | Deliverable | Acceptance gate | Status |
|---|---|---|---|
| 0 | Target architecture, ownership, contracts | Reviewed design and repository structure | Implemented |
| 1 | Core technical package, isolated Search database, shadow Search deployable | Independent boot, migrations, auth, replay, query parity | Boot, replay and duplicate replay validated locally |
| 2 | Search cutover | Complete historical backfill, dedicated live queue, no missing events, tenant auth parity, advanced search/comparison parity or explicit routing, rollback switch | In progress: live consumer implemented, validation pending |
| 3 | Catalog and Feed Import | Catalog owns writes, import uses contract, price history and outbox parity | Planned |
| 4 | Tracking | Signed links, redirect safety, click durability, campaign eligibility contract, load and failover tests | Planned |
| 5 | Fraud and Workflow | Event-driven dispatch, persisted decisions, idempotent Temporal activities, replay and failure tests | Planned |
| 6 | Revenue | Exclusive ledger ownership, atomic budget and settlement, reconcile every balance, no double debit, controlled write cutover | Planned |
| 7 | Merchant and Publisher | Identity/API key authority and tenant mapping contracts, rotation and revocation tests | Planned |
| 8 | Reporting, Webhooks, Notification | Independent projections, separate queues, deduplication and private tenant signals | Planned |
| 9 | Conversion | CPA/CPS/CPL, conversion dedupe and financial invariants | Planned |
| 10 | Retire legacy | No remaining route or data dependency; backup, restore, rollback and operational signoff | Planned |

## Phase 1 detail
Search shadow owns its own database and never writes legacy data. Existing Catalog outbox remains unchanged. Use operator-controlled export of retained OfferCreated/OfferUpdated payloads and authenticated replay into shadow Search. Replay is repeatable and stale-safe. This initial phase intentionally does not subscribe a live broker queue or change BFF routing; the existing search continues serving traffic. Next: declare distinct durable shadow queue before taking backfill snapshot, consume with ACK after commit, compare both responses, add authorization delegation and explicit gateway cutover. Stop before removing legacy data.
## Cutover checklist for each context
1. Define source of truth, public/internal API, events, migration and compatibility.
2. Provision isolated database/role and service image; run service-specific migrations.
3. Establish durable consumer queue before snapshot; replay idempotently; reconcile counts and versions.
4. Verify auth/tenant isolation, contracts, retries, timeout, health, metrics, and load.
5. Shadow reads and compare, then switch explicit route with rollback flag.
6. For writes, quiesce or fence old writer; reconcile and transfer authority once; no uncoordinated dual writes.
7. Monitor lag, error rate and invariants; rollback reads freely, writes require explicit reconciliation.
8. Remove legacy path only after acceptance evidence.

Phase 2 live queue instructions: [search-live.md](search-live.md). Phase 1 user evidence: 10 events applied, 10 duplicate replays ignored, 4 smartphone results sorted by price. Full parity remains pending.

Phase 2.1 evidence: 3 newly imported events published and processed, zero failures, projection parity OK (2026-11-29). Phase 2.2: dedicated Elasticsearch index and durable indexing backlog implemented; local validation pending. See [search-elasticsearch.md](search-elasticsearch.md).

Phase 2.2 validated locally: 14 indexed documents, zero pending, fuzzy smartfone returned 5 offers and price/merchant facets. Phase 2.3 implemented: [comparison and price history](search-comparison.md), local validation pending.

Phase 2.3 evidence: 14 historical snapshots, 5 merchant names, comparison and historical timestamp endpoints returned correct data. Phase 2.4 initial public-compatible authorization implemented; see [search-security.md](search-security.md). Validation pending.

Phase 2.4 evidence: API key and OAuth2 client credentials returned HTTP 200 on Search, legacy JWT 200, anonymous 401, fuzzy search with JWT returned 5 offers. Negative role/scope and cache outage tests pending. Phase 2.5 RoadRunner runtime and problem responses implemented; see [search-roadrunner.md](search-roadrunner.md). Validation pending.

Phase 2.5 evidence: live/ready up, anonymous 401 problem+json, API key and refreshed JWT success, projection parity OK. Phase 2.6 opt-in gateway read cutover implemented, default remains legacy. See [search-cutover.md](search-cutover.md). Local routing and rollback tests pending.

Phase 2.6 evidence: all four Search routes via gateway returned 200 and X-Affiliate-Backend: search-service; frontend recreated, browser and rollback pending. Phase 2.7 initial independent integration workflow and Kubernetes manifests implemented; see [search operations](search-operations.md). CI execution and cluster verification pending.

Phase 2.7: Kubernetes client dry-run passed for both deployments, service and HPA. Basic Search projection validation and Prometheus gauges added; runtime checks and CI pending.

Phase 3.1 Catalog isolated shadow write model implemented; see [catalog-shadow.md](catalog-shadow.md). No authority transfer or event publishing. Local validation pending.

Phase 3.1 local evidence: three offers, history rows and OfferCreated events after repeated import; health up. Phase 3.2 snapshot backfill and parity scripts added; see [catalog-backfill.md](catalog-backfill.md). No authority change.

Phase 3.2/3.3 local evidence: snapshot 10 merchants, 14 offers/history/outbox, target 11/17/17/17 including synthetic merchant; repeat backfill and all four parity checks passed. Phase 3.4 isolated manual shadow relay implemented, see [catalog-events.md](catalog-events.md); validation pending.

Phase 3.4 local evidence: three synthetic events published to isolated queue, repeat zero, parity OK. Phase 3.5 identity endpoint and delegated merchant authentication implemented; see [catalog-security.md](catalog-security.md). Runtime tests pending.

Phase 3.5 API key evidence: anonymous/invalid/publisher 401, merchant 200; JWT pending. Phase 3.6 tenant-scoped shadow read API and smoke script implemented; see [catalog-read-api.md](catalog-read-api.md). Runtime validation pending.

Phase 3.6 local evidence: migration 002, snapshot 13 merchants/17 offers/history/outbox, all parity and catalog read smoke checks passed. Phase 3.7.1 isolated Feed Import storage/job lifecycle implemented; see [feed-shadow.md](feed-shadow.md). Validation pending.

Phase 3.7.1 evidence: RustFS bucket, 296-byte CSV, job validated with 3 rows. HTTP health output not confirmed. Phase 3.7.2 shadow Messenger relay and consumer implemented; see [feed-messenger.md](feed-messenger.md).

Phase 3.7.2 local evidence: HTTP health 200, job validated three rows via Messenger, zero pending/failed; retries not fault-tested. Phase 3.7.3 shadow batch integration implemented, see [feed-catalog-integration.md](feed-catalog-integration.md).

Phase 3.7.3 local evidence: distributed job imported 3/3, receipt matches job ID, unchanged offers version 1, all parity checks pass, zero pending/failed. Phase 3.7.4 distributed price update acceptance script added; see [feed-catalog-update.md](feed-catalog-update.md). Runtime validation pending.

Phase 3.7.4 local evidence: price 49900 to 45900, version 1 to 2, both history snapshots and smoke test passed. Phase 3.7.5 isolated Catalog/Search event projection implemented; see [catalog-search-shadow.md](catalog-search-shadow.md). Runtime validation pending.

Phase 3.7.5 local evidence: four events processed, three ES documents, fuzzy query returned 45900/version 2, SQL history parity, replay four duplicates and zero indexed. ES outage recovered from pending backlog. Phase 3.8.1 persistent application write fence implemented; see [catalog-write-fence.md](catalog-write-fence.md). No authority transfer.

Phase 3.8.1 evidence: paused CLI import blocked, legacy resumed, all four parity checks passed. Phase 3.8.2 merchant scope permission probes and Keycloak provisioning implemented; see [catalog-write-security.md](catalog-write-security.md). No real writes enabled.

Phase 3.8.2 local evidence: four scopes present, anonymous and invalid JWT all 401 after image recreation; positive merchant JWT and negative role/scope tests pending. Phase 3.8.3 machine identity implemented, see [feed-oauth.md](feed-oauth.md). No authority transfer.

Phase 3.8.3 evidence: OAuth mode confirmed on all three containers, imported 3/3, shared secret refused 401. Phase 3.8.4 production-facing import API and ownership fence implemented, disabled by default; see [catalog-production-import.md](catalog-production-import.md).

Phase 3.8.4 local evidence: migration 004 applied, routes present, negative auth and paused ownership smoke passed, historical parity OK; authorized merchant and active-path tests pending. Phase 3.8.5 feed routing preparation implemented with closed gates; see [production-feed-routing.md](production-feed-routing.md).
