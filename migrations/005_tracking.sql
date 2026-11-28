CREATE TABLE IF NOT EXISTS merchant_redirect_hosts (
    merchant_id uuid NOT NULL REFERENCES merchants(id),
    host text NOT NULL,
    PRIMARY KEY (merchant_id, host)
);
CREATE TABLE IF NOT EXISTS tracking_links (
    id uuid PRIMARY KEY,
    publisher_id uuid NOT NULL REFERENCES publishers(id),
    offer_id uuid NOT NULL REFERENCES offers(id),
    campaign_id uuid NOT NULL REFERENCES campaigns(id),
    expires_at timestamptz NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE IF NOT EXISTS clicks (
    id uuid PRIMARY KEY,
    tracking_link_id uuid NOT NULL REFERENCES tracking_links(id),
    publisher_id uuid NOT NULL REFERENCES publishers(id),
    merchant_id uuid NOT NULL REFERENCES merchants(id),
    offer_id uuid NOT NULL REFERENCES offers(id),
    campaign_id uuid NOT NULL REFERENCES campaigns(id),
    cpc_minor integer NOT NULL CHECK (cpc_minor > 0),
    publisher_minor integer NOT NULL CHECK (publisher_minor >= 0 AND publisher_minor <= cpc_minor),
    currency char(3) NOT NULL,
    status varchar(20) NOT NULL DEFAULT 'recorded',
    recorded_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE IF NOT EXISTS tracking_outbox (
    id uuid PRIMARY KEY,
    click_id uuid NOT NULL REFERENCES clicks(id),
    event_type text NOT NULL,
    payload jsonb NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    published_at timestamptz
);
CREATE INDEX IF NOT EXISTS tracking_outbox_pending ON tracking_outbox (created_at, id) WHERE published_at IS NULL;
