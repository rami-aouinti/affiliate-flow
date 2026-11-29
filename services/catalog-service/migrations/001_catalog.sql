CREATE TABLE merchants (id uuid PRIMARY KEY, name varchar(500) NOT NULL);
CREATE TABLE IF NOT EXISTS offers (
    id uuid PRIMARY KEY,
    merchant_id uuid NOT NULL REFERENCES merchants(id),
    external_id varchar(200) NOT NULL,
    title varchar(500) NOT NULL,
    ean varchar(13),
    price_minor integer NOT NULL CHECK (price_minor >= 0),
    currency char(3) NOT NULL CHECK (currency = 'EUR'),
    destination_url text NOT NULL,
    version integer NOT NULL DEFAULT 1,
    UNIQUE (merchant_id, external_id)
);
CREATE TABLE IF NOT EXISTS catalog_outbox (
    id uuid PRIMARY KEY,
    offer_id uuid NOT NULL REFERENCES offers(id),
    event_type text NOT NULL,
    payload jsonb NOT NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    published_at timestamptz
);
CREATE INDEX IF NOT EXISTS catalog_outbox_pending ON catalog_outbox (created_at, id) WHERE published_at IS NULL;
CREATE TABLE offer_price_history (
    offer_id uuid NOT NULL REFERENCES offers(id),
    version integer NOT NULL,
    ean varchar(13),
    price_minor integer NOT NULL CHECK (price_minor >= 0),
    currency char(3) NOT NULL,
    observed_at timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (offer_id, version)
);
INSERT INTO offer_price_history (offer_id, version, ean, price_minor, currency, observed_at)
SELECT offer_id, (payload->>'version')::integer, payload->>'ean', (payload->>'price_minor')::integer, payload->>'currency', created_at
FROM catalog_outbox WHERE event_type IN ('OfferCreated','OfferUpdated')
ON CONFLICT DO NOTHING;
CREATE INDEX offer_price_history_ean ON offer_price_history (ean, observed_at DESC, offer_id, version);
