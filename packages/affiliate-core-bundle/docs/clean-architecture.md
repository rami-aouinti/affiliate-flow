# Clean Architecture
The core is technical, never a shared business model.
```mermaid
flowchart TD
  F[Symfony composition root] --> I[Infrastructure adapters]
  I --> A[Application ports and use cases]
  A --> D[Domain value objects and policies]
  I --> D
```
## Domain
Identity UUID, tenant context, scope policy, event envelope, backoff and trace context. No Symfony, DBAL or transport libraries.
## Application
Ports for clock, sleeper, token verifier/provider, cache, lock, object storage, confirmed publication, logger, transactions, inbox and outbox. AccessPolicy validates verified claims and scope policy, not tenant mapping. RetryExecutor requires caller classification and idempotence; it is bounded by attempt count, not total wall-clock budget. CircuitBreaker has explicit half-open probe and injected clock; state is local to one process. IdempotentConsumer requires inbox and transaction manager sharing the same database connection; ack remains the transport responsibility.
## Infrastructure
Redis, JWT/JWKS, client credentials, storage, RabbitMQ, DBAL, clock/sleeper and JSON/PSR logger implementations. PsrLoggerAdapter can wrap Monolog when configured by consumer. Symfony DI wires clock/sleeper and resilience services. Other ports require explicit per-service configuration; never silently share tenant data or DB connections.
## Compatibility
Previous namespace entry points remain aliases where classes were moved. Remaining flat modules are migration seams, not new domain dependencies. No changes to existing Catalog event schema, fences, or production gates. The tests use fakes; actual SQL atomicity and broker confirmations need integration tests. gRPC runtime/stubs and mTLS integration are not implemented by this refactor.
## Checks
composer install; php tests/smoke.php; php tests/architecture.php; php tests/application.php. The dependency scan catches direct forbidden namespace references; use a full dependency analyser as the next quality improvement.
