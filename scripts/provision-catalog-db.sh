#!/bin/bash
set -euo pipefail
: "${CATALOG_DB_PASSWORD:?Set CATALOG_DB_PASSWORD to a random hex string}"
[[ "$CATALOG_DB_PASSWORD" =~ ^[a-fA-F0-9]{32,128}$ ]] || { echo "Use a 32-128 character hex password" >&2; exit 1; }
docker compose exec -T postgres psql -v ON_ERROR_STOP=1 -U "${POSTGRES_USER:-affiliate}" -d postgres -v pw="$CATALOG_DB_PASSWORD" <<'SQL'
SELECT format('CREATE ROLE affiliate_catalog LOGIN PASSWORD %L', :'pw') WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname='affiliate_catalog') \gexec
SELECT format('ALTER ROLE affiliate_catalog PASSWORD %L', :'pw') \gexec
SELECT 'CREATE DATABASE affiliate_catalog OWNER affiliate_catalog' WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname='affiliate_catalog') \gexec
REVOKE CONNECT ON DATABASE affiliate_catalog FROM PUBLIC;
GRANT CONNECT ON DATABASE affiliate_catalog TO affiliate_catalog;
SQL
