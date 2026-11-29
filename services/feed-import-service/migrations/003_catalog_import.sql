ALTER TABLE feed_jobs DROP CONSTRAINT feed_jobs_status_check;
ALTER TABLE feed_jobs ADD CONSTRAINT feed_jobs_status_check CHECK (status IN ('queued','validated','imported','partial','failed'));
ALTER TABLE feed_jobs ADD COLUMN accepted integer NOT NULL DEFAULT 0;
ALTER TABLE feed_jobs ADD COLUMN rejected integer NOT NULL DEFAULT 0;
