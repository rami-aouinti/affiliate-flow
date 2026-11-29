#!/usr/bin/env bash
set -euo pipefail
bash scripts/catalog-cutover-preflight.sh
bash scripts/catalog-production-import-smoke-test.sh
bash scripts/production-feed-routing-smoke-test.sh
bash scripts/catalog-live-relay-smoke-test.sh
docker compose exec -T feed-import-service php bin/console app:feed:schedule | jq -e '.paused==true and .scheduled==0'
docker compose exec -T postgres psql -X -v ON_ERROR_STOP=1 -U affiliate -d affiliate_feed -c 'SELECT count(*) AS archived_jobs FROM legacy_feed_history; SELECT id,name,enabled,legacy_enabled FROM feed_sources;'
test "$(docker compose exec -T postgres psql -X -qAt -U affiliate -d affiliate_feed -c 'SELECT count(*) FROM feed_sources WHERE enabled')" = 0
echo 'Final protected-mode validation: OK (not cutover approval)'
