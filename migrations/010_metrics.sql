CREATE TABLE http_metrics (
    route varchar(160) NOT NULL,
    method varchar(12) NOT NULL,
    status integer NOT NULL,
    requests bigint NOT NULL DEFAULT 0,
    duration_seconds double precision NOT NULL DEFAULT 0,
    bucket_005 bigint NOT NULL DEFAULT 0,
    bucket_025 bigint NOT NULL DEFAULT 0,
    bucket_1 bigint NOT NULL DEFAULT 0,
    bucket_5 bigint NOT NULL DEFAULT 0,
    PRIMARY KEY (route, method, status)
);
