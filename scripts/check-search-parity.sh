#!/bin/bash
set -euo pipefail
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
for db in affiliate affiliate_search; do
  docker compose exec -T postgres psql -X -A -t -v ON_ERROR_STOP=1 -U affiliate -d "$db" -c "SELECT json_build_array(offer_id,merchant_id,title,ean,price_minor,currency,version)::text FROM search_offers ORDER BY offer_id" > "$tmp/$db"
done
diff -u "$tmp/affiliate" "$tmp/affiliate_search"
echo "Search projection parity: OK"
