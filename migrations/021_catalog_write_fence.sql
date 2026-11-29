CREATE TABLE catalog_write_control (singleton boolean PRIMARY KEY DEFAULT true CHECK (singleton), mode text NOT NULL CHECK (mode IN ('legacy','paused')));
INSERT INTO catalog_write_control (singleton,mode) VALUES (true,'legacy');
