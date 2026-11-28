CREATE TABLE IF NOT EXISTS search_offers (
    offer_id uuid PRIMARY KEY,
    merchant_id uuid NOT NULL,
    title varchar(500) NOT NULL,
    ean varchar(13),
    price_minor integer NOT NULL CHECK (price_minor >= 0),
    currency char(3) NOT NULL,
    version integer NOT NULL CHECK (version > 0)
);
CREATE INDEX IF NOT EXISTS search_offers_price ON search_offers (price_minor, offer_id);
CREATE INDEX IF NOT EXISTS search_offers_merchant ON search_offers (merchant_id);
CREATE INDEX IF NOT EXISTS search_offers_ean ON search_offers (ean);
CREATE TABLE IF NOT EXISTS search_inbox (
    event_id uuid PRIMARY KEY,
    processed_at timestamptz NOT NULL DEFAULT now()
);
