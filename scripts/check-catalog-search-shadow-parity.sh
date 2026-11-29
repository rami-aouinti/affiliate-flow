#!/usr/bin/env bash
set -euo pipefail
umask 077
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
db() { docker compose exec -T postgres psql -X -qAt -v ON_ERROR_STOP=1 -U affiliate -d "$1" -c "$2"; }
db affiliate_catalog "SELECT json_build_array(id,merchant_id,title,ean,price_minor,currency,version)::text FROM offers WHERE merchant_id='00000000-0000-4000-8000-000000000101' ORDER BY id" > "$tmp/catalog"
db affiliate_search_shadow "SELECT json_build_array(offer_id,merchant_id,title,ean,price_minor,currency,version)::text FROM search_offers ORDER BY offer_id" > "$tmp/search"
diff -u "$tmp/catalog" "$tmp/search"
db affiliate_catalog "SELECT json_build_array(h.offer_id,h.version,o.merchant_id,h.ean,h.price_minor,h.currency,h.observed_at)::text FROM offer_price_history h JOIN offers o ON o.id=h.offer_id WHERE o.merchant_id='00000000-0000-4000-8000-000000000101' ORDER BY h.offer_id,h.version" > "$tmp/catalog"
db affiliate_search_shadow "SELECT json_build_array(offer_id,version,merchant_id,ean,price_minor,currency,observed_at)::text FROM search_price_history ORDER BY offer_id,version" > "$tmp/search"
diff -u "$tmp/catalog" "$tmp/search"
test "$(db affiliate_search_shadow 'SELECT count(*) FROM search_index_pending')" = 0
echo 'Catalog/Search shadow projection and history parity: OK'
