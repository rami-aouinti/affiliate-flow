# Enterprise infrastructure
## Install
PHP 8.4 / Symfony 7.4. Runtime integrations remain opt-in. Composer require-dev includes PHPUnit, PHPStan, Deptrac, Redis client, DBAL and Monolog for development; consumers must explicitly require any optional adapters they use.
```yaml
affiliate_core:
  problem_details: true
  resilience:
    initial_delay_ms: 1000
    max_delay_ms: 300000
    failure_threshold: 3
    cooldown_seconds: 30.0
```
## Redis resilience
RedisTokenBucket uses Redis server time and atomic Lua, with one key per configured namespace and logical identity. Capacity is burst size; refill is capacity per window. Retry after is milliseconds. Use stable policy per key, namespace per service/environment, bounded cardinality, and return 429 at the HTTP boundary. Redis errors propagate: callers must explicitly define fail-open versus fail-closed policy per endpoint. No sliding window implementation.
DistributedCircuitBreaker uses RedisBreakerStore and a generation token, with a single half-open probe lease. Completed calls from older generations are ignored; concurrent closed calls are evaluated in completion order. Operations must finish before the probe lease expires. Redis availability is required; completion failure after successful work can create an ambiguous outcome, so retry only idempotent operations. Redis failover/eviction may lose state. Do not use breaker state for business correctness.
## Idempotency
DbalIdempotencyStore serializes requests by tenant, operation and key using PostgreSQL advisory transaction locks. Exact SHA-256 request fingerprint required; different body yields IdempotencyConflict. Map conflict to HTTP 409 in your controller. Execute local business DB changes using the exact same DBAL connection/transaction. No external network side effects inside the callback; use an outbox. Stored response is JSON array, max 1 MiB; no automatic expiration or HTTP middleware yet. Define retention and never store tokens or sensitive payloads unnecessarily.
## Durable outbox
Apply resources/sql/postgresql.sql then enterprise.sql via per-service migration only. DurableOutboxRelay locks one due row per transaction, invokes a confirmed publisher, marks published only after return, persists retry attempt with bounded jitter, and moves exhausted rows into logical dead-letter state. Requeue preserves original event ID. Monitor dead_at rows; operator authorization and audit are responsibility of caller. At-least-once, no global ordering. This does not replace existing catalog relay or its ownership fencing.
## gRPC and mTLS
MutualTlsClientFactory accepts CA, certificate and private key PEM from protected runtime secret store. It uses gRPC ChannelCredentials::createSsl; requires ext-grpc and grpc/grpc and generated client class. CallMetadata adds OAuth2 bearer, traceparent and deadline. Validate peer identity at server, verify access token separately, rotate certificates and never use insecure fallback. No server, generated protobuf, interceptor or live mTLS handshake is included yet.
## Observability
Existing TraceContext and TelemetryExporter remain available; use PsrLoggerAdapter with Monolog JSON formatter configured by the service. No full OpenTelemetry SDK or automatic context propagation yet.
## Quality
composer test runs prior smoke, architecture, application and PHPUnit tests. PHPUnit integration tests use isolated PostgreSQL schema and Redis namespace. Set CORE_TEST_DATABASE_URL and CORE_TEST_REDIS_URL only against disposable test infrastructure; otherwise these tests skip. CI supplies isolated containers. composer analyse runs PHPStan on inner layers, composer architecture runs Deptrac for canonical layers; legacy aliases are excluded. SQL relay test uses a failing callback, not a real broker failure. Validate real RabbitMQ, gRPC and TLS separately before release.
## Adoption
Register bundle, configure only required adapters, inject ports into applications. Do not automatically install optional tables or enable production writes. Existing service adapters and domain event schemas remain unchanged. Upgrade and smoke-test each microservice independently. No production cutover or backward data migration is performed.
