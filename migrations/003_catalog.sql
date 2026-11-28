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
