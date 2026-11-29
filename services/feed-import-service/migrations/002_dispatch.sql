ALTER TABLE feed_jobs ADD COLUMN dispatched_at timestamptz;
CREATE INDEX feed_jobs_dispatch_pending ON feed_jobs (created_at,id) WHERE status='queued' AND dispatched_at IS NULL;
