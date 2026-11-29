CREATE TABLE legacy_feed_history (
 id uuid PRIMARY KEY, merchant_id uuid NOT NULL, filename varchar(200) NOT NULL, format varchar(4) NOT NULL,
 status varchar(20) NOT NULL, accepted integer NOT NULL, rejected integer NOT NULL, errors jsonb NOT NULL,
 created_at timestamptz NOT NULL, finished_at timestamptz, dispatched_at timestamptz,
 legacy_object_key text, checksum char(64)
);
CREATE INDEX legacy_feed_history_merchant ON legacy_feed_history(merchant_id,created_at DESC);
CREATE TABLE feed_sources (
 id uuid PRIMARY KEY, merchant_id uuid NOT NULL, name varchar(120) NOT NULL, url text NOT NULL,
 format varchar(4) NOT NULL CHECK(format IN ('csv','xml','json')),
 interval_minutes integer NOT NULL CHECK(interval_minutes IN (15,60,360,1440)),
 enabled boolean NOT NULL DEFAULT false, legacy_enabled boolean NOT NULL DEFAULT false,
 next_run_at timestamptz NOT NULL, last_run_at timestamptz, last_job_id uuid, last_error text
);
CREATE INDEX feed_sources_due ON feed_sources(next_run_at,id) WHERE enabled;
