#!/usr/bin/env bash
set -euo pipefail
db(){ docker compose exec -T postgres psql -X -qAt -v ON_ERROR_STOP=1 -U affiliate -d "$1" -c "$2"; }
test "$(db affiliate "SELECT mode FROM catalog_write_control WHERE singleton=true")" = legacy
test "$(db affiliate_catalog "SELECT mode FROM catalog_import_control WHERE singleton=true")" = paused
test "$(db affiliate_catalog "SELECT enabled FROM catalog_relay_control WHERE singleton=true")" = f
for service in catalog-service feed-import-service feed-shadow-worker; do
  test "$(docker compose exec -T "$service" printenv FEED_CATALOG_AUTH_MODE)" = oauth
done
test "$(docker compose exec -T feed-import-service printenv FEED_PRODUCTION_ENABLED)" = 0
test "$(docker compose exec -T feed-shadow-worker printenv FEED_PRODUCTION_ENABLED)" = 0
for port in 8099 8103 8097; do curl -fsS --max-time 10 "http://localhost:$port/health/ready" >/dev/null; done
bash scripts/check-catalog-parity.sh
printf 'Legacy queued feeds: %s\n' "$(db affiliate "SELECT count(*) FROM feed_jobs WHERE status='queued'")"
printf 'Legacy enabled scheduled sources: %s\n' "$(db affiliate "SELECT count(*) FROM feed_sources WHERE enabled")"
printf 'Legacy pending catalog events: %s\n' "$(db affiliate "SELECT count(*) FROM catalog_outbox WHERE published_at IS NULL")"
echo 'Preflight checks passed (not activation approval).'
