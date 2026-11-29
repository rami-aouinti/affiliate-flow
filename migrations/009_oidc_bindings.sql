CREATE TABLE oidc_bindings (
    issuer text NOT NULL,
    subject text NOT NULL,
    merchant_id uuid REFERENCES merchants(id),
    publisher_id uuid REFERENCES publishers(id),
    PRIMARY KEY (issuer, subject),
    CHECK ((merchant_id IS NULL) <> (publisher_id IS NULL))
);
