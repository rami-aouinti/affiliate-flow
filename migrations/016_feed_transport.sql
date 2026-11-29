ALTER TABLE feed_jobs ADD COLUMN object_key text;
ALTER TABLE feed_jobs ADD COLUMN dispatched_at timestamptz;
ALTER TABLE feed_jobs ADD COLUMN content_sha256 char(64);
CREATE INDEX feed_jobs_dispatch_pending ON feed_jobs (created_at, id) WHERE status = 'queued' AND dispatched_at IS NULL;
