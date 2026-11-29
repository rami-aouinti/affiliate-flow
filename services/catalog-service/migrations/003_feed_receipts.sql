CREATE TABLE catalog_feed_receipts (
 job_id uuid PRIMARY KEY,
 request_hash char(64) NOT NULL,
 accepted integer NOT NULL,
 rejected integer NOT NULL,
 created_at timestamptz NOT NULL DEFAULT now()
);
