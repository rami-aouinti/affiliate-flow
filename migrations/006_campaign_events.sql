ALTER TABLE campaigns ADD COLUMN stream_version integer NOT NULL DEFAULT 0;
CREATE TABLE campaign_events (
    event_id uuid PRIMARY KEY,
    stream_id uuid NOT NULL REFERENCES campaigns(id),
    stream_version integer NOT NULL CHECK (stream_version > 0),
    event_type text NOT NULL,
    schema_version integer NOT NULL DEFAULT 1,
    payload jsonb NOT NULL,
    occurred_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (stream_id, stream_version)
);
INSERT INTO campaign_events (event_id, stream_id, stream_version, event_type, payload)
SELECT gen_random_uuid(), id, 1, 'CampaignImported',
jsonb_build_object('merchantId', merchant_id, 'name', name, 'currency', currency,
'cpcMinor', cpc_minor, 'publisherMinor', publisher_minor, 'balanceMinor', balance_minor, 'status', status)
FROM campaigns;
UPDATE campaigns SET stream_version = 1;
