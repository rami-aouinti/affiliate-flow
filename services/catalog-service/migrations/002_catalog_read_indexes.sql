CREATE INDEX IF NOT EXISTS catalog_offers_merchant_price ON offers (merchant_id, price_minor, id);
CREATE INDEX IF NOT EXISTS catalog_offers_merchant_ean ON offers (merchant_id, ean);
