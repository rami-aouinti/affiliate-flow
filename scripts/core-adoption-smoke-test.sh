#!/usr/bin/env bash
set -euo pipefail
for service in catalog-service feed-import-service search-service; do
  docker compose exec -T "$service" php bin/console lint:container
done
bash scripts/catalog-final-validation.sh
echo 'Core adoption protected-mode checks: OK'
