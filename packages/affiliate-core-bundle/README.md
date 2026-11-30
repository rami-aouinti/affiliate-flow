# Affiliate Core Bundle
Shared technical library for Symfony 7.4 / PHP 8.4. No business entities, no service-to-service network dependency. Install using the existing Composer path repository affiliate-flow/core @dev; register AffiliateCoreBundle in config/bundles.php. The bundle registers Problem Details exception subscriber, HealthChecks and HttpClientFactory. Existing per-service exception subscribers are excluded from auto-discovery to avoid duplication. Other adapters are explicitly constructed or configured by the service; optional dependencies listed in composer suggest must be installed by consumers.
## Modules
| Namespace | API | Notes |
|---|---|---|
| Security | JwtVerifier, JwksProvider, ServiceTokenProvider | RS256 issuer/audience/expiry validation, Redis cache, client credentials; trusted endpoint config only |
| Authorization | ScopePolicy::allows | Requires verified claims; no token verification itself |
| Tenant | TenantContext | Immutable tenant binding; repositories still must filter by tenant |
| Http | HttpClientFactory, RemoteFeedFetcher | Timeouts, no redirects; remote fetch exact HTTPS allowlist and private-network rejection |
| Grpc | ClientFactory, CallMetadata | TLS default, bearer metadata, deadlines; requires native extension and generated stubs |
| Messaging | ConfirmedPublisher | Durable topic, explicit queue bindings, mandatory messages, confirms; broker ACLs external |
| Event | EventEnvelope | New generic envelope; does not replace existing catalog wire contract |
| Outbox | Outbox::append / relayOne | Optional PostgreSQL schema; append requires active business transaction; at-least-once |
| Inbox | Inbox::claim | Must run inside same transaction as projection |
| Persistence | Transaction | DBAL transaction wrapper and guard |
| Cache | RedisCache, RedisLock | TTL cache, owner-token release; not a fencing token |
| Resilience | ExponentialBackoff, CircuitBreaker | Bounded delay, optional jitter; breaker process-local, not distributed |
| Observability | TraceContext, TelemetryExporter | W3C propagation helpers and best-effort OTLP JSON, not a full SDK |
| Metrics | PrometheusText | Numeric gauge/counter formatting, no label support yet |
| Logging | JsonLogger | JSON stderr allowlisted context, not Monolog integration yet |
| Health | HealthChecks | Aggregated dependency probes, endpoints owned by service |
| Exception | ApiExceptionSubscriber | RFC 9457 generic problem responses |
| Storage | FeedObjectStorage | S3-compatible Flysystem adapter |
| Validation | Uuid, EventIdentifier | UUID format and generation |
| Testing | Fixtures | Synthetic tenant IDs |
## Tests
Run composer install, then php tests/smoke.php. CI checks PHP syntax, Composer and smoke assertions. SQL examples in resources/sql/postgresql.sql are optional and must be adopted through per-service migrations. Never apply them to existing catalog tables or remove existing ownership fences.
## Adoption status
Bundle registered in Catalog, Feed and Search; shared exception handler replaces local auto-registered handlers. Other modules are provided as reusable implementations but existing service-specific adapters remain until integration tests and contract parity confirm migration. No production mode change. gRPC transport, protobuf generation, mTLS client certificates, framework interceptors, Monolog bridge, distributed circuit breaker, persistent outbox retry scheduling and broker/database fault-injection tests remain future integration work. See docs/architecture.md.

## Clean Architecture evolution
Canonical pure policies live in Domain; ports and orchestration in Application; concrete implementations in Infrastructure. Existing namespace aliases maintain runtime compatibility; not every old adapter has been moved yet. See [Clean Architecture](docs/clean-architecture.md). Run tests/architecture.php and tests/application.php in addition to tests/smoke.php. The architecture test is a lightweight source scan, not a complete static dependency graph.

## Enterprise additions
See [Enterprise guide](docs/enterprise.md) for distributed Redis circuit breaker, atomic token bucket, PostgreSQL idempotency, durable outbox retries/dead-letter state, mTLS client factory, Symfony configuration and quality tooling. Runtime integrations are opt-in. PHPUnit, PHPStan and Deptrac are development tools; isolated Redis and PostgreSQL CI tests are configured. No service is automatically switched to these adapters.

## Transport and observability additions
RedisSlidingWindow, explicit HTTP IdempotencyMiddleware, MonologFactory and SDK RequestTelemetrySubscriber are available. See [integration guide](../../docs/microservices/grpc-and-observability.md). The optional RPC transport retains existing catalog ownership controls; full production mTLS and exporter validation remain pending.
