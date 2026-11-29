-- Optional per-service schema; never apply to the existing catalog outbox.
CREATE TABLE IF NOT EXISTS core_inbox(event_id uuid PRIMARY KEY,received_at timestamptz NOT NULL DEFAULT now());
CREATE TABLE IF NOT EXISTS core_outbox(event_id uuid PRIMARY KEY,event_type text NOT NULL,payload jsonb NOT NULL,created_at timestamptz NOT NULL DEFAULT now(),published_at timestamptz);
CREATE INDEX IF NOT EXISTS core_outbox_pending ON core_outbox(created_at,event_id) WHERE published_at IS NULL;
