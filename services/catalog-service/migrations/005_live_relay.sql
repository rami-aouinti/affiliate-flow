CREATE TABLE catalog_relay_control (singleton boolean PRIMARY KEY DEFAULT true CHECK (singleton), enabled boolean NOT NULL DEFAULT false);
INSERT INTO catalog_relay_control(singleton,enabled) VALUES(true,false);
CREATE TABLE catalog_relay_retry (
 event_id uuid PRIMARY KEY REFERENCES catalog_outbox(id) ON DELETE CASCADE,
 attempts integer NOT NULL CHECK(attempts>0),
 next_attempt_at timestamptz NOT NULL,
 last_failed_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE catalog_relay_stats (singleton boolean PRIMARY KEY DEFAULT true CHECK(singleton), confirmed bigint NOT NULL DEFAULT 0, failures bigint NOT NULL DEFAULT 0);
INSERT INTO catalog_relay_stats(singleton) VALUES(true);
