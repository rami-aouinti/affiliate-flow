CREATE TABLE search_index_pending (offer_id uuid PRIMARY KEY REFERENCES search_offers(offer_id) ON DELETE CASCADE, queued_at timestamptz NOT NULL DEFAULT now());
INSERT INTO search_index_pending (offer_id) SELECT offer_id FROM search_offers ON CONFLICT DO NOTHING;
