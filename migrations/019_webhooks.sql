CREATE TABLE webhook_endpoints (
 id uuid PRIMARY KEY,
 merchant_id uuid NOT NULL REFERENCES merchants(id),
 url text NOT NULL,
 secret text NOT NULL,
 enabled boolean NOT NULL DEFAULT true,
 created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE webhook_deliveries (
 id uuid PRIMARY KEY,
 endpoint_id uuid NOT NULL REFERENCES webhook_endpoints(id),
 event_id uuid NOT NULL REFERENCES revenue_outbox(id),
 body text NOT NULL,
 status text NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','delivered','dead')),
 attempts integer NOT NULL DEFAULT 0,
 next_attempt_at timestamptz NOT NULL DEFAULT now(),
 last_http_status integer,
 last_error text,
 delivered_at timestamptz,
 created_at timestamptz NOT NULL DEFAULT now(),
 UNIQUE(endpoint_id,event_id)
);
CREATE INDEX webhook_due ON webhook_deliveries(next_attempt_at,id) WHERE status = 'pending';
CREATE INDEX webhook_owner ON webhook_endpoints(merchant_id);
