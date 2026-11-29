#!/usr/bin/env bash
set -euo pipefail
db(){ docker compose exec -T postgres psql -X -qAt -v ON_ERROR_STOP=1 -U affiliate -d affiliate_catalog -c "$1"; }
test "$(db "SELECT mode FROM catalog_import_control WHERE singleton=true")" = paused
test "$(db "SELECT enabled FROM catalog_relay_control WHERE singleton=true")" = f
before=$(db "SELECT count(*) FROM catalog_outbox WHERE published_at IS NOT NULL")
docker compose exec -T catalog-service php bin/console app:catalog:live-publish --limit=10 | jq -e '.paused==true and .published==0 and .failed==0'
test "$before" = "$(db "SELECT count(*) FROM catalog_outbox WHERE published_at IS NOT NULL")"
curl -fsS http://localhost:8099/metrics | grep '^catalog_live_'
bash scripts/check-catalog-parity.sh
echo 'Live relay closed-gate smoke: OK'
