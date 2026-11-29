#!/usr/bin/env bash
set -euo pipefail
url=http://localhost:8099/api/v1/catalog/imports
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST "$url")" = 401
test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST -H 'Authorization: Bearer invalid-token' "$url")" = 401
test "$(curl -sS -o /dev/null -w '%{http_code}' "$url/00000000-0000-4000-8000-000000000101")" = 401
test "$(docker compose exec -T postgres psql -X -qAt -U affiliate -d affiliate_catalog -c 'SELECT mode FROM catalog_import_control WHERE singleton=true')" = paused
echo 'Production import anonymous/invalid JWT protection and paused ownership: OK'
if [[ -n "${MERCHANT_TOKEN:-}" ]]; then
  test "$(curl -sS -o /dev/null -w '%{http_code}' -X POST -H "Authorization: Bearer $MERCHANT_TOKEN" -H 'Content-Type: application/json' -H 'Idempotency-Key: 00000000-0000-4000-8000-000000000102' --data '{"rows":[{}]}' "$url")" = 503
  echo 'Authorized merchant blocked by ownership fence: OK'
else
  echo 'Skipped authenticated fence probe (MERCHANT_TOKEN not set)'
fi
bash scripts/check-catalog-parity.sh
