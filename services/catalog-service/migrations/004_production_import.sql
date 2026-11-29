CREATE TABLE catalog_import_control (singleton boolean PRIMARY KEY DEFAULT true CHECK (singleton), mode text NOT NULL CHECK (mode IN ('paused','active')));
INSERT INTO catalog_import_control (singleton,mode) VALUES (true,'paused');
CREATE TABLE catalog_import_receipts (
 merchant_id uuid NOT NULL REFERENCES merchants(id),
 job_id uuid NOT NULL,
 request_hash char(64) NOT NULL,
 result jsonb NOT NULL,
 created_at timestamptz NOT NULL DEFAULT now(),
 PRIMARY KEY (merchant_id,job_id)
);
