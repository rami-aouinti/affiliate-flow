#!/bin/bash
set -euo pipefail
: "${FEED_DB_PASSWORD:?Set FEED_DB_PASSWORD to a random hex string}"
[[ "$FEED_DB_PASSWORD" =~ ^[a-fA-F0-9]{32,128}$ ]] || { echo "Use a 32-128 character hex password" >&2; exit 1; }
docker compose exec -T postgres psql -v ON_ERROR_STOP=1 -U "${POSTGRES_USER:-affiliate}" -d postgres -v pw="$FEED_DB_PASSWORD" <<'SQL'
SELECT format('CREATE ROLE affiliate_feed LOGIN PASSWORD %L', :'pw') WHERE NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname='affiliate_feed') \gexec
SELECT format('ALTER ROLE affiliate_feed PASSWORD %L', :'pw') \gexec
SELECT 'CREATE DATABASE affiliate_feed OWNER affiliate_feed' WHERE NOT EXISTS (SELECT 1 FROM pg_database WHERE datname='affiliate_feed') \gexec
REVOKE CONNECT ON DATABASE affiliate_feed FROM PUBLIC;
GRANT CONNECT ON DATABASE affiliate_feed TO affiliate_feed;
SQL
