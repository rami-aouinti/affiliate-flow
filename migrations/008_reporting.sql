CREATE TABLE reporting_inbox (
    event_id uuid PRIMARY KEY,
    processed_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE reporting_daily (
    day date NOT NULL,
    merchant_id uuid NOT NULL,
    publisher_id uuid NOT NULL,
    campaign_id uuid NOT NULL,
    offer_id uuid NOT NULL,
    currency char(3) NOT NULL,
    recorded bigint NOT NULL DEFAULT 0,
    validated bigint NOT NULL DEFAULT 0,
    rejected bigint NOT NULL DEFAULT 0,
    settled bigint NOT NULL DEFAULT 0,
    unfunded bigint NOT NULL DEFAULT 0,
    charge_minor bigint NOT NULL DEFAULT 0,
    publisher_minor bigint NOT NULL DEFAULT 0,
    platform_minor bigint NOT NULL DEFAULT 0,
    PRIMARY KEY (day, merchant_id, publisher_id, campaign_id, offer_id, currency)
);
CREATE INDEX reporting_publisher_day ON reporting_daily (publisher_id, day);
CREATE INDEX reporting_merchant_day ON reporting_daily (merchant_id, day);
