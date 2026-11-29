#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
compose=(docker compose -f compose.yaml -f compose.rr.yaml)
console() { "${compose[@]}" exec -T api php bin/console "$@"; }
base="${BASE_URL:-http://localhost:8080}"
command -v jq >/dev/null
command -v curl >/dev/null
console app:migrate
demo=$(console app:demo:partners)
merchant=$(jq -er '.merchant.id' <<<"$demo")
publisher=$(jq -er '.publisher.apiKey' <<<"$demo")
campaign=$(jq -er '.campaignId' <<<"$demo")
console app:catalog:import "$merchant" fixtures/catalog.csv
console app:tracking:approve-host "$merchant" merchant.example
console app:catalog:publish --limit=1000
console app:search:consume --limit=1000
offer=$(curl -fsS -H "X-Api-Key: $publisher" "$base/api/v1/offers?merchantId=$merchant" | jq -er '.items[0].offer_id')
path=$(curl -fsS -H "X-Api-Key: $publisher" -H 'Content-Type: application/json' -d "$(jq -nc --arg o "$offer" --arg c "$campaign" '{offerId:$o,campaignId:$c}')" "$base/api/v1/tracking-links" | jq -er '.path')
[[ "$path" =~ ^/r/[a-z0-9.-]+$ ]]
headers=$(mktemp)
trap 'rm -f "$headers"' EXIT
code=$(curl -sS -o /dev/null -D "$headers" -w '%{http_code}' "$base$path")
[[ "$code" == 302 ]]
click=$(awk 'tolower($1)=="x-click-id:" {gsub(/\r/,"",$2);print $2}' "$headers")
[[ "$click" =~ ^[0-9a-f-]{36}$ ]]
console app:click:decide "$click" accept demo-e2e
console app:click:decide "$click" accept demo-e2e
console app:reporting:publish --limit=1000
console app:reporting:consume --limit=1000
report=$(curl -fsS -H "X-Api-Key: $publisher" "$base/api/v1/reports/daily?role=publisher")
jq -e '([.items[].amount_minor|tonumber]|add)==20' <<<"$report" >/dev/null
state=$(console app:campaign:replay "$campaign")
jq -e '.balanceMinor==99970' <<<"$state" >/dev/null
echo 'PASS: import, search, tracking, idempotent settlement, reporting and replay'
echo "Synthetic campaign: $campaign"
