# Reliability, observability and deployment

## Local development
Keep current minimal compose setup (PHP, PostgreSQL, RabbitMQ) and existing service names; add opt-in profiles for search/cache, identity, UI, telemetry and analytics only after implementation. Avoid starting all services on resource-constrained hosts. Current README commands are the starting point; new profiles and Kubernetes commands must be tested before publication. No mandatory Kafka or Temporal; RabbitMQ is enough for the current model.

## Proposed production topology
Traefik/load balancer -> multiple stateless tracking replicas -> durable PostgreSQL write + outbox -> RabbitMQ -> fraud/revenue workers -> reporting. Use redundant database/broker across failure domains, connection pooling, TLS, backups and isolated worker pools. Separate import CPU/memory from click path. No single-node compose availability claim.

## Objectives (proposed, unmeasured)
| Metric | Target |
|---|---|
| Tracking p95 server latency | <50 ms under agreed synthetic load |
| Tracking throughput | 1,000 clicks/s |
| Tracking availability | 99.99% monthly, defined eligible requests |
| Catalog | 10 million offers |
| Recovery | Initial RPO <= 5 min, RTO <= 60 min, validate experimentally |

Record hardware, traffic model, response errors, durability and sample window. Report p50/p95/p99 and error rate. Availability SLI counts eligible successful durable redirects; monitor downstream merchant separately. Do not infer HA from replica count.

## Telemetry (AF-030)
OpenTelemetry trace context on HTTP and messages; correlate click, fraud and settlement without exposing token or PII. Prometheus metrics: request rate/errors/duration, durable clicks, outbox age, queue depth, retries/DLQ, import duration, index lag, settlement failures and reconciliation discrepancy. Grafana dashboards; Loki logs; Tempo traces. Keep metric labels low-cardinality; IDs only in restricted logs/traces. Alert on error-budget burn, outbox age, DLQ growth, DB saturation and ledger discrepancy.

## Runbooks
- Broker outage: preserve outbox, alert backlog age, restore broker, drain slowly, reconcile.
- DB outage: fail durable writes explicitly; restore DB, verify health and ledger consistency.
- Search outage: bounded SQL fallback or explicit unavailable response; rebuild index from source.
- Import failure: quarantine bad rows, inspect snapshot, resume checkpoint; do not expire unseen offers on partial run.
- Fraud/settlement backlog: pause aggressive scaling if database saturated, inspect DLQ, replay authorized events idempotently.
- Cache outage: fallback within limits; reject unverifiable redirect/authorization.

## Kubernetes (AF-032)
Helm chart with deployments, services, resource requests/limits, readiness/startup/liveness probes, HPA, disruption budget, network policies, secrets and migration job. Readiness checks required dependencies; liveness does not restart healthy processes merely because a dependency is down. Rolling update, rollback and compatible schema migrations. Load test replicas and worker autoscaling.

## Disaster recovery (AF-033)
Encrypted DB backups and PITR, object snapshot retention, broker definitions and recovery plan. Store backups in separate failure domain. Restore to isolated environment; validate counts, balances, outbox/inbox and search rebuild. Measure RPO/RTO and document gaps. Schedule restore drills; never treat backup existence as proof of recoverability.

## Performance (AF-031)
k6 scenarios: warmup, steady load, ramp, spike, soak, recovery; use local synthetic links only. Assert no duplicate charge, no accepted-click loss, p95 and error rate. Inject broker/cache outage and worker restart. Publish baseline and bottleneck report; tune before raising targets.
