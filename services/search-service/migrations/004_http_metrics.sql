CREATE TABLE http_metrics (
route varchar(160) NOT NULL, method varchar(10) NOT NULL, status integer NOT NULL,
requests bigint NOT NULL, duration_seconds double precision NOT NULL,
bucket_005 bigint NOT NULL, bucket_025 bigint NOT NULL, bucket_1 bigint NOT NULL, bucket_5 bigint NOT NULL,
PRIMARY KEY(route,method,status)
);
