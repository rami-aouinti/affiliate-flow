ALTER TABLE fraud_assessments ADD COLUMN features jsonb NOT NULL DEFAULT '{}'::jsonb;
ALTER TABLE fraud_assessments ADD COLUMN shadow_score integer CHECK (shadow_score BETWEEN 0 AND 100);
ALTER TABLE fraud_assessments ADD COLUMN shadow_rules jsonb NOT NULL DEFAULT '[]'::jsonb;
CREATE INDEX clicks_publisher_velocity ON clicks(publisher_id,recorded_at,id);
CREATE INDEX fraud_assessments_time ON fraud_assessments(assessed_at);
CREATE TABLE fraud_policy_config (
 id integer PRIMARY KEY CHECK (id = 1),
 version integer NOT NULL CHECK (version >= 2),
 repeat_limit integer NOT NULL CHECK (repeat_limit BETWEEN 1 AND 100),
 minute_limit integer NOT NULL CHECK (minute_limit BETWEEN 1 AND 10000),
 repeat_weight integer NOT NULL CHECK (repeat_weight BETWEEN 0 AND 100),
 minute_weight integer NOT NULL CHECK (minute_weight BETWEEN 0 AND 100),
 threshold integer NOT NULL CHECK (threshold BETWEEN 1 AND 100)
);
INSERT INTO fraud_policy_config VALUES (1,2,1,10,60,60,60);
