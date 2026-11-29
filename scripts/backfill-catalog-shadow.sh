#!/usr/bin/env bash
set -euo pipefail
umask 077
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
db() { docker compose exec -T postgres psql -X -q -v ON_ERROR_STOP=1 -U affiliate -d "$1" "${@:2}"; }
# Export one repeatable-read snapshot as a stream of SQL COPY statements.
db affiliate -At <<'SQL' > "$tmp/snapshot.sql"
BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY;
SELECT 'COPY stage_merchants (id,name) FROM STDIN;';
COPY (SELECT id,name FROM merchants ORDER BY id) TO STDOUT;
SELECT '\.';
SELECT 'COPY stage_offers FROM STDIN;';
COPY (SELECT id,merchant_id,external_id,title,ean,price_minor,currency,destination_url,version FROM offers ORDER BY id) TO STDOUT;
SELECT '\.';
SELECT 'COPY stage_history FROM STDIN;';
COPY (SELECT offer_id,version,ean,price_minor,currency,observed_at FROM offer_price_history ORDER BY offer_id,version) TO STDOUT;
SELECT '\.';
SELECT 'COPY stage_outbox FROM STDIN;';
COPY (SELECT id,offer_id,event_type,payload,created_at,published_at FROM catalog_outbox ORDER BY id) TO STDOUT;
SELECT '\.';
COMMIT;
SQL
{
cat <<'SQL'
BEGIN;
LOCK TABLE merchants, offers, offer_price_history, catalog_outbox IN SHARE ROW EXCLUSIVE MODE;
CREATE TEMP TABLE stage_merchants (LIKE merchants INCLUDING DEFAULTS) ON COMMIT DROP;
CREATE TEMP TABLE stage_offers (LIKE offers INCLUDING DEFAULTS) ON COMMIT DROP;
CREATE TEMP TABLE stage_history (LIKE offer_price_history INCLUDING DEFAULTS) ON COMMIT DROP;
CREATE TEMP TABLE stage_outbox (LIKE catalog_outbox INCLUDING DEFAULTS) ON COMMIT DROP;
SQL
cat "$tmp/snapshot.sql"
cat <<'SQL'
DO $$ BEGIN
IF EXISTS (SELECT 1 FROM offers o JOIN stage_offers s ON o.id=s.id WHERE o.merchant_id<>s.merchant_id OR o.external_id<>s.external_id OR o.version>s.version) OR EXISTS (SELECT 1 FROM offers o JOIN stage_offers s USING(merchant_id,external_id) WHERE o.id<>s.id) THEN RAISE EXCEPTION 'Catalog identity/version conflict; aborting backfill'; END IF;
IF EXISTS (SELECT 1 FROM offer_price_history h JOIN stage_history s USING(offer_id,version) WHERE to_jsonb(h)<>to_jsonb(s)) OR EXISTS (SELECT 1 FROM catalog_outbox o JOIN stage_outbox s USING(id) WHERE o.offer_id<>s.offer_id OR o.event_type<>s.event_type OR o.payload<>s.payload OR o.created_at<>s.created_at) THEN RAISE EXCEPTION 'Historical conflict; aborting backfill'; END IF;
END $$;
INSERT INTO merchants SELECT * FROM stage_merchants ON CONFLICT(id) DO UPDATE SET name=EXCLUDED.name;
INSERT INTO offers SELECT * FROM stage_offers ON CONFLICT(id) DO UPDATE SET title=EXCLUDED.title,ean=EXCLUDED.ean,price_minor=EXCLUDED.price_minor,currency=EXCLUDED.currency,destination_url=EXCLUDED.destination_url,version=EXCLUDED.version;
INSERT INTO offer_price_history SELECT * FROM stage_history ON CONFLICT(offer_id,version) DO NOTHING;
INSERT INTO catalog_outbox SELECT * FROM stage_outbox ON CONFLICT(id) DO UPDATE SET published_at=EXCLUDED.published_at;
SELECT 'snapshot merchants='||count(*) FROM stage_merchants;
SELECT 'snapshot offers='||count(*) FROM stage_offers;
SELECT 'snapshot history='||count(*) FROM stage_history;
SELECT 'snapshot outbox='||count(*) FROM stage_outbox;
COMMIT;
SQL
} | db affiliate_catalog
echo 'Catalog snapshot imported; no events published.'
