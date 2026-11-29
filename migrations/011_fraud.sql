CREATE INDEX clicks_pending_fraud ON clicks (recorded_at, id) WHERE status = 'recorded';
CREATE INDEX clicks_link_velocity ON clicks (tracking_link_id, recorded_at, id);
CREATE TABLE fraud_assessments (
    click_id uuid PRIMARY KEY REFERENCES clicks(id),
    score integer NOT NULL CHECK (score BETWEEN 0 AND 100),
    rules jsonb NOT NULL,
    policy_version integer NOT NULL,
    assessed_at timestamptz NOT NULL DEFAULT now()
);
