#!/usr/bin/env bash
set -euo pipefail
demo=$(docker compose exec -T api php bin/console app:demo:partners)
merchant=$(jq -er '.merchant.id' <<<"$demo")
key=$(jq -er '.publisher.apiKey' <<<"$demo")
docker compose exec -T api php bin/console app:catalog:import "$merchant" fixtures/catalog.csv
docker compose exec -T api php bin/console app:catalog:publish --limit=100
docker compose exec -T api php bin/console app:search:consume --limit=100
docker compose exec -T search-service php bin/console app:search:consume --limit=100
bash scripts/check-search-parity.sh
base=http://localhost:8097
curl -fsS "$base/health/ready"
test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/api/v1/offers")" = 401
test "$(curl -sS -o /dev/null -w '%{http_code}' -H 'X-Api-Key: invalid' "$base/api/v1/offers")" = 401
curl -fsS -H "X-Api-Key: $key" "$base/api/v1/offers?merchantId=$merchant" | jq -e '.items|length == 3'
curl -fsS -H "X-Api-Key: $key" "$base/api/v1/products/4006381333931/price-history" | jq -e --arg m "$merchant" 'any(.items[]; .merchant_id == $m and .observed_at != null)'
curl -fsS -D - -o /dev/null -H "X-Api-Key: $key" http://localhost:8088/api/v1/offers | grep -qi '^X-Affiliate-Backend: search-service'
echo 'Search smoke tests: OK'
