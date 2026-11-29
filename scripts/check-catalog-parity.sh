#!/usr/bin/env bash
set -euo pipefail
umask 077
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
for table in merchants offers offer_price_history catalog_outbox; do
  case "$table" in merchants) cols='id,name'; order='id';; offers) cols='id,merchant_id,external_id,title,ean,price_minor,currency,destination_url,version'; order='id';; offer_price_history) cols='offer_id,version,ean,price_minor,currency,observed_at'; order='offer_id,version';; catalog_outbox) cols='id,offer_id,event_type,payload,created_at,published_at'; order='id';; esac
  for db in affiliate affiliate_catalog; do
    docker compose exec -T postgres psql -X -qAt -v ON_ERROR_STOP=1 -U affiliate -d "$db" -c "SELECT json_build_array($cols)::text FROM $table WHERE $(if [[ $table == merchants ]]; then echo "id <> '00000000-0000-4000-8000-000000000101'"; elif [[ $table == offers ]]; then echo "merchant_id <> '00000000-0000-4000-8000-000000000101'"; else echo "offer_id IN (SELECT id FROM offers WHERE merchant_id <> '00000000-0000-4000-8000-000000000101')"; fi) ORDER BY $order" > "$tmp/$db"
  done
  diff -u "$tmp/affiliate" "$tmp/affiliate_catalog"
  echo "$table parity: OK"
done
echo 'Catalog parity: OK (excluding reserved synthetic merchant)'
