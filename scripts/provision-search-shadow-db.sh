#!/bin/bash
set -euo pipefail
: "${SEARCH_PROJECTION_DB_PASSWORD:?Set SEARCH_PROJECTION_DB_PASSWORD to a random hex string}"
[[ "$SEARCH_PROJECTION_DB_PASSWORD" =~ ^[a-fA-F0-9]{32,128}$ ]] || { echo "Use a 32-128 character hex password" >&2; exit 1; }
docker compose exec -T postgres psql -v ON_ERROR_STOP=1 -U "${POSTGRES_USER:-affiliate}" -d postgres -v pw="$SEARCH_PROJECTION_DB_PASSWORD" <<'SQL'
SELECT format('CREATE ROLE affiliate_search_shadow LOGIN PASSWORD %L', :'pw') WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname='affiliate_search_shadow') \gexec
SELECT format('ALTER ROLE affiliate_search_shadow PASSWORD %L', :'pw') \gexec
SELECT 'CREATE DATABASE affiliate_search_shadow OWNER affiliate_search_shadow' WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname='affiliate_search_shadow') \gexec
REVOKE CONNECT ON DATABASE affiliate_search_shadow FROM PUBLIC;
GRANT CONNECT ON DATABASE affiliate_search_shadow TO affiliate_search_shadow;
SQL
