#!/usr/bin/env bash
set -euo pipefail
base=http://localhost:8099
a=$(docker compose exec -T api php bin/console app:demo:partners)
b=$(docker compose exec -T api php bin/console app:demo:partners)
merchant=$(jq -er '.merchant.id' <<<"$a")
key=$(jq -er '.merchant.apiKey' <<<"$a")
other=$(jq -er '.merchant.apiKey' <<<"$b")
publisher=$(jq -er '.publisher.apiKey' <<<"$a")
docker compose exec -T api php bin/console app:catalog:import "$merchant" fixtures/catalog.csv
bash scripts/backfill-catalog-shadow.sh
bash scripts/check-catalog-parity.sh
test "$(curl -sS -o /dev/null -w '%{http_code}' "$base/api/v1/catalog/offers")" = 401
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "X-Api-Key: $publisher" "$base/api/v1/catalog/offers")" = 401
curl -fsS -H "X-Api-Key: $key" "$base/api/v1/catalog/offers" | jq -e --arg m "$merchant" '.items|length == 3 and all(.[]; .merchant_id == $m)'
id=$(curl -fsS -H "X-Api-Key: $key" "$base/api/v1/catalog/offers?limit=1&maxPriceMinor=10000" | jq -er '.items[0].id')
curl -fsS -H "X-Api-Key: $key" "$base/api/v1/catalog/offers/$id" | jq -e --arg id "$id" '.id == $id'
curl -fsS -H "X-Api-Key: $key" "$base/api/v1/catalog/offers/$id/price-history" | jq -e '.items|length == 1'
curl -fsS -H "X-Api-Key: $other" "$base/api/v1/catalog/offers" | jq -e '.items|length == 0'
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "X-Api-Key: $other" "$base/api/v1/catalog/offers/$id")" = 404
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "X-Api-Key: $other" "$base/api/v1/catalog/offers/$id/price-history")" = 404
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "X-Api-Key: $key" "$base/api/v1/catalog/offers?limit=101")" = 400
test "$(curl -sS -o /dev/null -w '%{http_code}' -H "X-Api-Key: $other" "$base/api/v1/catalog/offers?merchantId=$merchant")" = 400
echo 'Catalog read smoke tests: OK'
