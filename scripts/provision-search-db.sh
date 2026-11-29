#!/bin/bash
set -euo pipefail
: "${SEARCH_DB_PASSWORD:?Set SEARCH_DB_PASSWORD to a random hex string}"
[[ "$SEARCH_DB_PASSWORD" =~ ^[a-fA-F0-9]{32,128}$ ]] || { echo "Use a 32-128 character hex password" >&2; exit 1; }
docker compose exec -T postgres psql -v ON_ERROR_STOP=1 -U "${POSTGRES_USER:-affiliate}" -d postgres -v pw="$SEARCH_DB_PASSWORD" <<'SQL'
SELECT format('CREATE ROLE affiliate_search LOGIN PASSWORD %L', :'pw') WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname='affiliate_search') \gexec
SELECT format('ALTER ROLE affiliate_search PASSWORD %L', :'pw') \gexec
SELECT 'CREATE DATABASE affiliate_search OWNER affiliate_search' WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname='affiliate_search') \gexec
REVOKE CONNECT ON DATABASE affiliate_search FROM PUBLIC;
GRANT CONNECT ON DATABASE affiliate_search TO affiliate_search;
SQL
