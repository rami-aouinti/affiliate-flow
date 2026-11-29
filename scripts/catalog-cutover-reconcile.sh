#!/usr/bin/env bash
set -euo pipefail
db(){ docker compose exec -T postgres psql -X -qAt -v ON_ERROR_STOP=1 -U affiliate -d "$1" -c "$2"; }
test "$(db affiliate "SELECT mode FROM catalog_write_control WHERE singleton=true")" = paused
test "$(db affiliate_catalog "SELECT mode FROM catalog_import_control WHERE singleton=true")" = paused
test "$(db affiliate_catalog "SELECT enabled FROM catalog_relay_control WHERE singleton=true")" = f
test "$(db affiliate "SELECT count(*) FROM feed_jobs WHERE status='queued'")" = 0
test "$(db affiliate "SELECT count(*) FROM feed_sources WHERE enabled")" = 0
for name in worker feed-consumer api-rr; do
  if [[ "$(docker inspect --format '{{.State.Running}}' "affiliate-flow-$name-1" 2>/dev/null || true)" == true ]]; then
    echo "Stop legacy $name before final reconciliation." >&2; exit 1
  fi
done
bash scripts/backfill-catalog-shadow.sh
bash scripts/check-catalog-parity.sh
echo 'Final snapshot reconciled. Gates unchanged. No activation performed.'
