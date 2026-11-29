CREATE TABLE live_notifications (
    id bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    topic text NOT NULL,
    published_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX live_notifications_pending ON live_notifications (id) WHERE published_at IS NULL;
CREATE TABLE warehouse_delivery (
    event_id uuid PRIMARY KEY,
    delivered_at timestamptz NOT NULL DEFAULT now()
);
