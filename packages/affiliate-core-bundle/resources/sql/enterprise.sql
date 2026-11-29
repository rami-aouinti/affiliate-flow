-- Apply only via each service's own migrations, after postgresql.sql.
CREATE TABLE IF NOT EXISTS core_idempotency (
 tenant_id uuid NOT NULL, operation varchar(120) NOT NULL, request_key varchar(128) NOT NULL,
 request_hash char(64) NOT NULL, response jsonb NOT NULL, created_at timestamptz NOT NULL DEFAULT now(),
 PRIMARY KEY(tenant_id,operation,request_key)
);
ALTER TABLE core_outbox ADD COLUMN IF NOT EXISTS attempts integer NOT NULL DEFAULT 0;
ALTER TABLE core_outbox ADD COLUMN IF NOT EXISTS next_attempt_at timestamptz NOT NULL DEFAULT now();
ALTER TABLE core_outbox ADD COLUMN IF NOT EXISTS last_failed_at timestamptz;
ALTER TABLE core_outbox ADD COLUMN IF NOT EXISTS dead_at timestamptz;
CREATE INDEX IF NOT EXISTS core_outbox_due ON core_outbox(next_attempt_at,created_at,event_id) WHERE published_at IS NULL AND dead_at IS NULL;
