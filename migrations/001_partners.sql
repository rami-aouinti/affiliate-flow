CREATE TABLE IF NOT EXISTS merchants (
    id uuid PRIMARY KEY,
    name varchar(200) NOT NULL
);
CREATE TABLE IF NOT EXISTS publishers (
    id uuid PRIMARY KEY,
    name varchar(200) NOT NULL,
    key_hash char(64) NOT NULL UNIQUE,
    key_version integer NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS campaigns (
    id uuid PRIMARY KEY,
    merchant_id uuid NOT NULL REFERENCES merchants(id),
    name varchar(200) NOT NULL,
    currency char(3) NOT NULL CHECK (currency = 'EUR'),
    cpc_minor integer NOT NULL CHECK (cpc_minor > 0),
    publisher_minor integer NOT NULL CHECK (publisher_minor >= 0 AND publisher_minor <= cpc_minor),
    balance_minor bigint NOT NULL DEFAULT 0 CHECK (balance_minor >= 0),
    status varchar(10) NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'active', 'paused', 'closed'))
);
CREATE TABLE IF NOT EXISTS campaign_deposits (
    campaign_id uuid NOT NULL REFERENCES campaigns(id),
    idempotency_key varchar(100) NOT NULL,
    amount_minor integer NOT NULL CHECK (amount_minor > 0),
    PRIMARY KEY (campaign_id, idempotency_key)
);
