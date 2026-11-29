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
