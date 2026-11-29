CREATE TABLE feed_sources (
    id uuid PRIMARY KEY,
    merchant_id uuid NOT NULL REFERENCES merchants(id),
    name varchar(120) NOT NULL,
    url text NOT NULL,
    format varchar(4) NOT NULL CHECK (format IN ('csv','xml','json')),
    interval_minutes integer NOT NULL CHECK (interval_minutes IN (15,60,360,1440)),
    enabled boolean NOT NULL DEFAULT true,
    next_run_at timestamptz NOT NULL DEFAULT now(),
    last_run_at timestamptz,
    last_job_id uuid REFERENCES feed_jobs(id),
    last_error text
);
CREATE INDEX feed_sources_due ON feed_sources (next_run_at, id) WHERE enabled;
CREATE INDEX feed_sources_merchant ON feed_sources (merchant_id, id);
