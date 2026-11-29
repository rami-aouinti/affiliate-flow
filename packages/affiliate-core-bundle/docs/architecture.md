# Core architecture and integration guide
## Boundaries
Core is a versioned in-process Composer dependency. Each service owns its schema, event contracts, routes, tenant lookup and domain rules. Never centralize business entities or share a database connection across bounded contexts.
## Security
Construct JwksProvider with trusted issuer JWKS URL and Redis URL, then JwtVerifier with issuer and audience. Reject null verification results. Apply ScopePolicy to verified claims and resolve tenant server-side. ServiceTokenProvider takes token endpoint, secret, client ID and scope; invalidate on 401 and retry only idempotent requests. Secrets via environment/secret stores, never in logs.
## Transport
HttpClientFactory creates bounded clients; retry only safe operations or operations protected by idempotency keys. RemoteFeedFetcher is for untrusted feed URLs, not internal service endpoints. For gRPC install ext-grpc and grpc/grpc, generate stubs using protoc, call ClientFactory and CallMetadata; no generated RPC implemented in this phase. TLS by default; local insecure explicitly loopback-only.
## Reliability
In a local DB transaction write aggregate and Outbox::append. RelayOne locks pending rows and calls a confirmed publisher before marking published. A crash after broker confirmation can duplicate delivery. Consumers call Inbox::claim and update projection atomically, ack after commit. Event ordering is not guaranteed; apply aggregate version checks. Existing catalog ownership and retry rules must remain in service code. No cross-service transaction.
## Observability
TraceContext parses traceparent and generates child span IDs; pass metadata at boundaries. TelemetryExporter sends best-effort OTLP JSON with configured service name. JsonLogger accepts only selected context keys; never put secrets in event name. PrometheusText exposes numeric metrics; avoid high-cardinality tenant IDs. HealthChecks returns status and checks; expose only minimal readiness info externally.
## Redis
Use namespace separation and bounded TTL. RedisLock releases only matching owner; expiration does not protect stale writers, use DB fencing for correctness.
## Release and adoption
Run Core Quality CI, rebuild each consumer, run service smoke and parity tests. Existing production gates stay closed. Roll back code using a known-good commit/image if no schema changes; optional SQL not automatically installed. Path dependency is copied at build time. No production version tag yet.
