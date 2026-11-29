CREATE TABLE feed_jobs (
    id uuid PRIMARY KEY,
    merchant_id uuid NOT NULL REFERENCES merchants(id),
    filename varchar(200) NOT NULL,
    format varchar(4) NOT NULL CHECK (format IN ('csv','xml','json')),
    payload text NOT NULL,
    status varchar(20) NOT NULL DEFAULT 'queued' CHECK (status IN ('queued','completed','partial','failed')),
    accepted integer NOT NULL DEFAULT 0,
    rejected integer NOT NULL DEFAULT 0,
    errors jsonb NOT NULL DEFAULT '[]',
    created_at timestamptz NOT NULL DEFAULT now(),
    finished_at timestamptz
);
CREATE INDEX feed_jobs_pending ON feed_jobs (created_at, id) WHERE status = 'queued';
CREATE INDEX feed_jobs_merchant ON feed_jobs (merchant_id, created_at DESC);
