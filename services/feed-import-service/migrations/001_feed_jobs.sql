CREATE TABLE feed_jobs (
 id uuid PRIMARY KEY,
 merchant_id uuid NOT NULL,
 filename varchar(200) NOT NULL,
 format varchar(4) NOT NULL CHECK (format IN ('csv','xml','json')),
 object_key text NOT NULL UNIQUE,
 checksum char(64) NOT NULL,
 size_bytes integer NOT NULL CHECK (size_bytes BETWEEN 1 AND 1048576),
 status text NOT NULL DEFAULT 'queued' CHECK (status IN ('queued','validated','failed')),
 row_count integer NOT NULL DEFAULT 0,
 created_at timestamptz NOT NULL DEFAULT now(),
 finished_at timestamptz
);
CREATE INDEX feed_jobs_pending ON feed_jobs (created_at,id) WHERE status='queued';
CREATE INDEX feed_jobs_merchant ON feed_jobs (merchant_id,created_at DESC);
