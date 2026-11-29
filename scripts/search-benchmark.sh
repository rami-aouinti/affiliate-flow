#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
if [[ -z "${PUBLISHER_KEY:-}" && -z "${TOKEN:-}" ]]; then
  echo 'Export PUBLISHER_KEY or TOKEN first' >&2
  exit 2
fi
api_id=$(docker compose ps -q api)
network=$(docker inspect --format '{{range $name, $network := .NetworkSettings.Networks}}{{println $name}}{{end}}' "$api_id" | head -n 1)
if [[ -z "$network" ]]; then echo 'API network not found' >&2; exit 2; fi
mkdir -p benchmarks/search
stamp=$(date -u +%Y%m%dT%H%M%SZ)
export PUBLISHER_KEY TOKEN
mode="${SEARCH_MODE:-basic}"
target="${1:-all}"
if [[ "$target" == all ]]; then targets=(legacy search gateway); else targets=("$target"); fi
failed=0
for name in "${targets[@]}"; do
  case "$name" in
    legacy) base=http://api:8080; marker=; vus="${VUS:-2}"; pause="${PAUSE_SECONDS:-1}";;
    search) base=http://search-service:8080; marker=; vus="${VUS:-2}"; pause="${PAUSE_SECONDS:-1}";;
    gateway) base=http://gateway:8088; marker=1; vus="${VUS:-1}"; pause="${PAUSE_SECONDS:-2}";;
    *) echo "Invalid target: $name" >&2; exit 2;;
  esac
  echo "=== $name / $mode ==="
  docker run --rm --network "$network" \
    -e PUBLISHER_KEY -e TOKEN -e BASE_URL="$base" -e SEARCH_MODE="$mode" \
    -e EXPECT_SEARCH_HEADER="$marker" -e VUS="$vus" -e PAUSE_SECONDS="$pause" \
    -e DURATION="${DURATION:-30s}" -e MAX_P95_MS="${MAX_P95_MS:-2000}" \
    -v "$PWD/infra/k6:/scripts:ro" grafana/k6:0.57.0 run /scripts/search.js \
    2>&1 | tee "benchmarks/search/$stamp-$name-$mode.txt" || failed=1
done
exit "$failed"
