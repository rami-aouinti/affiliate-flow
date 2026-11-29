# Catalog, ingestion and discovery (AF-013–018, AF-027, AF-034)

## Data model
MerchantFeed(id, merchantId, sourceType, approvedSource, schedule, credentialRef); ImportJob(id, feedId, snapshotId, checksum, state, checkpoint, counts); Product(id, normalizedBrand, GTIN, MPN); Offer(id, merchantId, externalId, productId, priceMinor, currency, availability, approvedUrl, version, lastSeen); PriceSnapshot(offerId, observedAt, priceMinor, currency). Unique merchant/external ID; canonical product identity is separate from offer identity.

## Ingestion pipeline
Schedule -> acquire renewable feed lease with fencing token -> download bounded snapshot -> validate content type/size -> parse stream -> normalize -> validate row -> match canonical product -> batch upsert -> outbox -> bulk index -> finalize report. Store snapshot checksum, parser version and checkpoint. CSV uses streaming reader, XML disables external entities, JSON uses bounded streaming parser. Connector adapters implement common normalized record contract. Credentials stored as secret references. Network fetching follows SSRF policy; restrict egress, redirects and DNS/IP resolution.

Use bounded chunks (initial 500, tune from metrics), separate transaction per chunk, deterministic keys and idempotent upserts. Resume after checkpoint only after commit; track rejected rows with sanitized reasons. Incremental feed compares normalized content checksum. For full snapshots, expire missing offers only after successful complete import; partial or failed feed must not remove offers. Retry transient errors with jitter; DLQ terminal errors; backpressure based on queue depth and database capacity. Keep per-feed concurrency bounded.

## Matching
Normalize validated GTIN/EAN; use brand + MPN as secondary evidence. Conflicts and ambiguous matches go to review. Never merge by title alone. Audit merges and preserve merchant offer identifiers. Capture price history only on actual change (with deterministic observation ID).

## Search
Elasticsearch index stores denormalized active offer fields and event version; query by text, facets, price, category, brand, availability. Use stable sort and cursor/search_after for deep pagination. Bulk updates compare source version to prevent stale overwrite. Rebuild new index from authoritative snapshot plus event catch-up, verify counts, swap alias atomically, retain rollback index briefly. SQL fallback for minimal local profile; index lag surfaced in response.

## Cache
Redis cache-aside for hot queries and link metadata; tenant-aware keys, TTL, invalidation on policy/offer changes, bounded fallback. Never allow stale cache alone to bypass revoked links or redirect allowlists. Rate-limit abuse per applicable identity; define fail-open vs fail-closed explicitly per endpoint.

## Recommendations
Begin with popularity/category baseline, then content similarity. Filter inactive offers and tenant restrictions. Evaluate precision@K and coverage on synthetic data; document cold start, ranking explanation, sponsored distinction and privacy. No mandatory ML infrastructure.

## Scale targets (not measurements)
10 million offers, 1,000 merchants, bounded-memory import. Benchmark at progressively larger synthetic datasets; record duration, memory, throughput, queue lag, rejected rows and index freshness.
