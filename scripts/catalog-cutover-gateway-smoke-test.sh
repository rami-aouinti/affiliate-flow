#!/usr/bin/env bash
set -euo pipefail
tmp=$(mktemp)
trap 'rm -f "$tmp"' EXIT
for path in catalog/imports/00000000-0000-4000-8000-000000000102 feeds; do
  code=$(curl -sS --max-time 10 -D "$tmp" -o /dev/null -w '%{http_code}' "http://localhost:8088/api/v1/$path")
  test "$code" = 401
  if [[ "$path" == feeds ]]; then marker=feed-import-service; else marker=catalog-service; fi
  grep -qi "^X-Affiliate-Backend: $marker" "$tmp"
done
code=$(curl -sS -o /dev/null -w '%{http_code}' -X POST http://localhost:8088/internal/catalog/production-batch)
case "$code" in 403|404|418) ;; *) echo "Unexpected internal status: $code"; exit 1;; esac
echo 'Gateway routing and internal denial: OK'
