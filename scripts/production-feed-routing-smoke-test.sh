#!/usr/bin/env bash
set -euo pipefail
feed=http://localhost:8103/api/v1/feeds
catalog=http://localhost:8099/internal/catalog/production-batch
check() { local expected=$1; shift; local actual; actual=$(curl -sS --max-time 20 -o /dev/null -w '%{http_code}' "$@"); [[ "$actual" == "$expected" ]] || { echo "Expected $expected, got $actual for ${*: -1}" >&2; exit 1; }; }
check 401 "$feed"
check 401 -X POST "$feed"
check 401 "$feed/00000000-0000-4000-8000-000000000101"
check 401 -X POST "$catalog"
check 401 -X POST -H 'Authorization: Bearer invalid-token' "$catalog"
test "$(docker compose exec -T feed-import-service printenv FEED_PRODUCTION_ENABLED)" = 0
test "$(docker compose exec -T feed-shadow-worker printenv FEED_PRODUCTION_ENABLED)" = 0
test "$(docker compose exec -T postgres psql -X -qAt -U affiliate -d affiliate_catalog -c 'SELECT mode FROM catalog_import_control WHERE singleton=true')" = paused
echo 'Production feed and internal catalog anonymous access rejected; both write gates closed.'
if [[ -n "${MERCHANT_TOKEN:-}" ]]; then
  check 503 -X POST -H "Authorization: Bearer $MERCHANT_TOKEN" -H 'Content-Type: application/json' -H 'Idempotency-Key: 00000000-0000-4000-8000-000000000102' --data '{"filename":"demo.csv","content":"test"}' "$feed"
  echo 'Authorized feed intake blocked: OK'
else
  echo 'Skipped merchant JWT probe (MERCHANT_TOKEN not set)'
fi
bash scripts/check-catalog-parity.sh
