CREATE TABLE click_validations (
    click_id uuid PRIMARY KEY REFERENCES clicks(id),
    accepted boolean NOT NULL,
    reason varchar(200) NOT NULL,
    decided_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE settlements (
    click_id uuid PRIMARY KEY REFERENCES clicks(id),
    campaign_id uuid NOT NULL REFERENCES campaigns(id),
    publisher_id uuid NOT NULL REFERENCES publishers(id),
    charge_minor integer NOT NULL CHECK (charge_minor > 0),
    publisher_minor integer NOT NULL CHECK (publisher_minor >= 0),
    platform_minor integer NOT NULL CHECK (platform_minor >= 0),
    currency char(3) NOT NULL CHECK (currency = 'EUR'),
    settled_at timestamptz NOT NULL DEFAULT now(),
    CHECK (charge_minor = publisher_minor + platform_minor)
);
CREATE TABLE revenue_outbox (
    id uuid PRIMARY KEY,
    click_id uuid NOT NULL REFERENCES clicks(id),
    event_type text NOT NULL,
    payload jsonb NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    published_at timestamptz,
    UNIQUE (click_id, event_type)
);
CREATE INDEX revenue_outbox_pending ON revenue_outbox (created_at, id) WHERE published_at IS NULL;
