CREATE TABLE search_price_history (offer_id uuid NOT NULL, version integer NOT NULL, merchant_id uuid NOT NULL, ean varchar(13), price_minor integer NOT NULL CHECK (price_minor >= 0), currency char(3) NOT NULL CHECK (currency = 'EUR'), observed_at timestamptz, PRIMARY KEY (offer_id,version));
CREATE INDEX search_price_history_ean ON search_price_history(ean,observed_at DESC,offer_id,version);
CREATE TABLE search_merchant_names (merchant_id uuid PRIMARY KEY, name text NOT NULL);
