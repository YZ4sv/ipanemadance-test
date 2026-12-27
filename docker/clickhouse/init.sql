CREATE DATABASE IF NOT EXISTS telemetry;

CREATE TABLE IF NOT EXISTS telemetry.http_request_logs
(
    id UInt64,
    request_id String,
    method LowCardinality(String),
    path String,
    query_params String,
    request_headers String,
    request_body String,
    status_code UInt16,
    duration_ms UInt32,
    ip_address String,
    user_id Nullable(UInt64),
    user_agent String,
    created_at DateTime64(3, 'UTC')
)
ENGINE = MergeTree()
PARTITION BY toYYYYMM(created_at)
ORDER BY (created_at, status_code, method, path);
