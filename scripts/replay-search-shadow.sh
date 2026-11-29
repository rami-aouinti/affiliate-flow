#!/bin/bash
set -euo pipefail
: "${SEARCH_SHADOW_SECRET:?Set SEARCH_SHADOW_SECRET}"
# Read only committed retained catalog events. Pipe each event independently.
docker compose exec -T postgres psql -X -A -t -v ON_ERROR_STOP=1 -U "${POSTGRES_USER:-affiliate}" -d "${POSTGRES_DB:-affiliate}" -c 'SELECT payload::text FROM catalog_outbox ORDER BY created_at,id' |
while IFS= read -r event; do
  curl -fsS --max-time 10 -H "X-Search-Shadow-Secret: $SEARCH_SHADOW_SECRET" -H 'Content-Type: application/json' --data-binary "$event" http://localhost:8097/internal/search/events
  printf '\n'
done
