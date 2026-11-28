# Event sourcing and CQRS

CQRS separates command and query models; event sourcing stores domain events as the authoritative history for selected aggregates. Neither requires the other. Use CRUD for straightforward profiles and catalog metadata.

## Campaign aggregate
Commands: CreateCampaign, DepositBudget, ActivateCampaign, ChargeClick.
Events: CampaignCreated, BudgetDeposited, CampaignActivated, ClickCharged, SettlementRejected (where appropriate).
Rehydrate the aggregate from ordered events; check active status, currency, sufficient balance and click uniqueness before appending.

## Storage design
events(event_id UUID primary key, stream_id UUID, stream_version bigint, event_type text, schema_version int, payload jsonb, occurred_at timestamptz).
Unique(stream_id, stream_version). Use expected-version checks and bounded retries on concurrent writes. Append events, settlement uniqueness record, ledger entries and outbox atomically within the revenue context. Avoid floating point arithmetic.

## Integration
Event envelope: event_id, type, schema_version, aggregate_id, aggregate_version, occurred_at, correlation_id, causation_id, payload.
Outbox relay publishes with broker confirms; crash recovery may publish duplicates. Consumers record event IDs in an inbox within the same transaction as their updates, then acknowledge. Use retry/backoff and DLQ.

## Read side
Search projects OfferUpdated; reporting projects ClickRecorded, ClickValidated and ClickSettled. Replay from retained authoritative events or suitable durable source; checkpoint progress and use an isolated rebuild target before switching. Replays must not issue payouts or external side effects. Snapshots are an optional optimization, never the source of truth.

## Tests
Concurrent charges with limited budget, duplicate deliveries, crash after commit before ack, stream version conflict, deterministic replay, event schema migration and projection lag.
