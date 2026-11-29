#!/usr/bin/env bash
set -euo pipefail
umask 077
tmp=$(mktemp -d)
remote_dir=''
remote=''
cleanup() { rm -rf "$tmp"; if [[ -n "$remote_dir" ]]; then docker compose exec -T feed-import-service rm -f "$remote_dir/update.csv" || true; docker compose exec -T feed-import-service rmdir "$remote_dir" || true; fi; }
trap cleanup EXIT
db() { docker compose exec -T postgres psql -X -qAt -v ON_ERROR_STOP=1 -U affiliate -d "$1" -c "$2"; }
merchant=00000000-0000-4000-8000-000000000101
offer=$(db affiliate_catalog "SELECT id FROM offers WHERE merchant_id='$merchant' AND external_id='demo-phone'")
test -n "$offer"
before=$(db affiliate_catalog "SELECT version FROM offers WHERE id='$offer'")
oldprice=$(db affiliate_catalog "SELECT price_minor FROM offers WHERE id='$offer'")
newprice=45900; if [[ $oldprice == 45900 ]]; then newprice=44900; fi
sed "s/,49900,EUR,/,${newprice},EUR,/" fixtures/catalog.csv > "$tmp/update.csv"
remote_dir=$(docker compose exec -T feed-import-service mktemp -d /tmp/feed-update-XXXXXX)
remote="$remote_dir/update.csv"
docker compose exec -T feed-import-service sh -c 'cat > "$1"' sh "$remote" < "$tmp/update.csv"
job=$(docker compose exec -T feed-import-service php bin/console app:feed:shadow submit "$remote" | jq -er .id)
docker compose exec -T feed-import-service php bin/console app:feed:dispatch
for attempt in $(seq 1 60); do
  status=$(db affiliate_feed "SELECT status FROM feed_jobs WHERE id='$job'")
  [[ $status == imported ]] && break
  [[ $status == failed || $status == partial ]] && { echo "Unexpected job status: $status"; exit 1; }
  sleep 2
done
test "$status" = imported
test "$(db affiliate_feed "SELECT accepted||':'||rejected FROM feed_jobs WHERE id='$job'")" = '3:0'
after=$((before+1))
test "$(db affiliate_catalog "SELECT price_minor||':'||version FROM offers WHERE id='$offer'")" = "$newprice:$after"
test "$(db affiliate_catalog "SELECT count(*) FROM offer_price_history WHERE offer_id='$offer' AND ((version=$before AND price_minor=$oldprice) OR (version=$after AND price_minor=$newprice))")" = 2
test "$(db affiliate_catalog "SELECT count(*) FROM catalog_outbox WHERE offer_id='$offer' AND event_type='OfferUpdated' AND (payload->>'version')::integer=$after AND (payload->>'price_minor')::integer=$newprice")" = 1
# Reconstruct the exact PHP-encoded request from the same file, using the service's reader and client.
docker compose exec -T feed-import-service php -r 'require "vendor/autoload.php"; $reader=new App\Infrastructure\Import\FeedReader(); $client=new App\Infrastructure\Import\CatalogClient(getenv("FEED_CATALOG_URL"),getenv("FEED_CATALOG_SECRET")); $rows=iterator_to_array($reader->read($argv[1]),false); $result=$client->import($argv[2],$argv[3],$rows); if ($result!==["accepted"=>3,"rejected"=>0]) exit(1); echo "Receipt replay: OK\n";' "$remote" "$job" "$merchant"
test "$(db affiliate_catalog "SELECT version FROM offers WHERE id='$offer'")" = "$after"
test "$(db affiliate_catalog "SELECT count(*) FROM catalog_feed_receipts WHERE job_id='$job'")" = 1
# Conflict: same ID but different body, use container environment without printing secrets.
docker compose exec -T feed-import-service php -r 'require "vendor/autoload.php"; $r=new App\Infrastructure\Import\FeedReader(); $rows=iterator_to_array($r->read($argv[1]),false); $rows[0]["priceMinor"]++; $response=Symfony\Component\HttpClient\HttpClient::create()->request("POST",getenv("FEED_CATALOG_URL"),["headers"=>["X-Feed-Catalog-Secret"=>getenv("FEED_CATALOG_SECRET"),"Idempotency-Key"=>$argv[2]],"json"=>["merchantId"=>$argv[3],"rows"=>$rows],"timeout"=>15]); if ($response->getStatusCode()!==409) exit(1); echo "Receipt conflict: HTTP 409\n";' "$remote" "$job" "$merchant"
test "$(db affiliate_catalog "SELECT version FROM offers WHERE id='$offer'")" = "$after"
docker compose exec -T catalog-service php bin/console app:catalog:shadow-publish --limit=100
test "$(db affiliate_catalog "SELECT count(*) FROM catalog_outbox WHERE offer_id='$offer' AND event_type='OfferUpdated' AND (payload->>'version')::integer=$after AND published_at IS NOT NULL")" = 1
bash scripts/check-catalog-parity.sh
echo "Price update: $oldprice -> $newprice cents; version $before -> $after"
echo 'Feed Catalog update smoke tests: OK'
