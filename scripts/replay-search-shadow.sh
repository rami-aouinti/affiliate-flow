#!/bin/bash
set -euo pipefail
: "${SEARCH_SHADOW_SECRET:?Set SEARCH_SHADOW_SECRET}"
# Read committed retained events with their original historical metadata.
docker compose exec -T postgres psql -X -A -t -v ON_ERROR_STOP=1 -U "${POSTGRES_USER:-affiliate}" -d "${POSTGRES_DB:-affiliate}" <<'SQL' |
SELECT (c.payload::jsonb || jsonb_build_object(
    'observedAt', to_char(COALESCE(h.observed_at, c.created_at) AT TIME ZONE 'UTC', 'YYYY-MM-DD"T"HH24:MI:SS.US"Z"'),
    'merchantName', m.name
))::text
FROM catalog_outbox c
JOIN merchants m ON m.id = (c.payload->>'merchantId')::uuid
LEFT JOIN offer_price_history h ON h.offer_id = c.offer_id AND h.version = (c.payload->>'version')::integer
ORDER BY c.created_at, c.id;
SQL
while IFS= read -r event; do
  curl -fsS --max-time 30 -H "X-Search-Shadow-Secret: $SEARCH_SHADOW_SECRET" -H 'Content-Type: application/json' --data-binary "$event" http://localhost:8097/internal/search/events
  printf '\n'
done
