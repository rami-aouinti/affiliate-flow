#!/usr/bin/env bash
set -euo pipefail
umask 077
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
db(){ docker compose exec -T postgres psql -X -q -v ON_ERROR_STOP=1 -U affiliate -d "$1" "${@:2}"; }
db affiliate -At <<'SQL' > "$tmp/snapshot"
BEGIN ISOLATION LEVEL REPEATABLE READ READ ONLY;
SELECT 'COPY stage_history FROM STDIN;';
COPY (SELECT id,merchant_id,filename,format,status,accepted,rejected,errors,created_at,finished_at,dispatched_at,object_key,content_sha256 FROM feed_jobs WHERE status<>'queued' ORDER BY id) TO STDOUT;
SELECT '\.';
SELECT 'COPY stage_sources FROM STDIN;';
COPY (SELECT id,merchant_id,name,url,format,interval_minutes,false,enabled,next_run_at,last_run_at,last_job_id,last_error FROM feed_sources ORDER BY id) TO STDOUT;
SELECT '\.';
COMMIT;
SQL
{
cat <<'SQL'
BEGIN;
CREATE TEMP TABLE stage_history (LIKE legacy_feed_history) ON COMMIT DROP;
CREATE TEMP TABLE stage_sources (LIKE feed_sources) ON COMMIT DROP;
LOCK TABLE legacy_feed_history,feed_sources IN SHARE ROW EXCLUSIVE MODE;
SQL
cat "$tmp/snapshot"
cat <<'SQL'
DO $$ BEGIN
IF EXISTS(SELECT 1 FROM feed_sources WHERE enabled) THEN RAISE EXCEPTION 'Target scheduling already enabled'; END IF;
IF EXISTS(SELECT 1 FROM legacy_feed_history h JOIN stage_history s USING(id) WHERE to_jsonb(h)<>to_jsonb(s)) THEN RAISE EXCEPTION 'History conflict'; END IF;
IF EXISTS(SELECT 1 FROM feed_sources f JOIN stage_sources s USING(id) WHERE f.merchant_id<>s.merchant_id) THEN RAISE EXCEPTION 'Source tenant conflict'; END IF;
END $$;
INSERT INTO legacy_feed_history SELECT * FROM stage_history ON CONFLICT(id) DO NOTHING;
INSERT INTO feed_sources SELECT * FROM stage_sources ON CONFLICT(id) DO UPDATE SET name=EXCLUDED.name,url=EXCLUDED.url,format=EXCLUDED.format,interval_minutes=EXCLUDED.interval_minutes,legacy_enabled=EXCLUDED.legacy_enabled,next_run_at=EXCLUDED.next_run_at,last_run_at=EXCLUDED.last_run_at,last_job_id=EXCLUDED.last_job_id,last_error=EXCLUDED.last_error;
SELECT 'Archived terminal jobs: '||count(*) FROM legacy_feed_history;
SELECT 'Copied sources (disabled): '||count(*) FROM feed_sources;
COMMIT;
SQL
} | db affiliate_feed
