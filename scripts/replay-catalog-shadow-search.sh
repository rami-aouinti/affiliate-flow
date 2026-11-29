#!/usr/bin/env bash
set -euo pipefail
# Replay retained synthetic events through the isolated publisher; never change publication markers.
docker compose exec -T search-shadow-service php bin/console app:search:consume --limit=0
docker compose exec -T postgres psql -X -qAt -v ON_ERROR_STOP=1 -U affiliate -d affiliate_catalog -c "SELECT payload::text FROM catalog_outbox WHERE offer_id IN (SELECT id FROM offers WHERE merchant_id='00000000-0000-4000-8000-000000000101') ORDER BY (payload->>'version')::integer DESC,id" | docker compose exec -T catalog-service php -r 'require "vendor/autoload.php"; $p=new App\Infrastructure\Messaging\CatalogPublisher(getenv("RABBITMQ_HOST"),getenv("RABBITMQ_USER"),getenv("RABBITMQ_PASSWORD")); while (($line=fgets(STDIN))!==false) { $e=json_decode($line,true,64,JSON_THROW_ON_ERROR); $p->publish($e["eventId"],$e["type"],$line); }'
docker compose exec -T search-shadow-service php bin/console app:search:consume --limit=1000
docker compose exec -T search-shadow-service php bin/console app:search:elastic:sync --limit=500
