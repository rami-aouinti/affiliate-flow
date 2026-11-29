CREATE TABLE admin_audit (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    subject varchar(255) NOT NULL,
    operation varchar(100) NOT NULL,
    occurred_at timestamptz NOT NULL DEFAULT now()
);
