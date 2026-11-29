CREATE TABLE search_index_pending (
    offer_id uuid PRIMARY KEY,
    queued_at timestamptz NOT NULL DEFAULT now()
);
INSERT INTO search_index_pending (offer_id) SELECT offer_id FROM search_offers ON CONFLICT DO NOTHING;
