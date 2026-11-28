# Reliability, security and operations

## Reliability
- Stateless HTTP replicas behind a load balancer; health probes and graceful shutdown.
- Timeouts and bounded retries with jitter; retry only safe/idempotent operations.
- Durable outbox, broker confirms, manual acknowledgements, inbox deduplication and DLQ.
- Separate worker pools and bounded queue prefetch; monitor queue lag and backpressure.
- PostgreSQL backups and restore drills; production redundancy is separate from local Compose.

## Security
TLS, hashed high-entropy API keys with rotation and revocation, OAuth2/OIDC for portal users, least privilege and tenant-level authorization. Signed expiring tracking links, approved merchant targets, SSRF protections on feed fetching, rate limiting, schema validation and parameterized SQL. Do not log secrets or raw personal data; define retention and access controls. No real user tracking in the demo.

## Observability
Measure request rate, errors, p95/p99 latency, queue lag, outbox age, projection lag and settlement discrepancies. Use correlation IDs in structured logs. Proposed exercise SLO: 99.9% successful eligible redirect requests over 30 days; validate latency targets through load tests. No measured SLO yet.

## Quality gates
Composer validation, PHP lint, coding standards, PHPStan, PHPUnit unit/integration/functional suites, dependency audit and Compose smoke tests. CI should fail on real failures; do not mark unimplemented checks green.
