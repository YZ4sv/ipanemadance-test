---
name: booking-security-telemetry
description: Implements OTP attempt limits, SMS rate limits, PII masking, audit logs, and ClickHouse export. Use when changing auth, SMS, HTTP logging, or telemetry.
---

# Booking security and telemetry

## Checklist

- OTP verify uses a transaction and `lockForUpdate`. Five wrong codes set `invalidated_at`.
- `SendOtpAction` checks `SmsRateLimiter` before sending and writes `sms_provider_logs` with IP, including `rate_limited`.
- Phone cooldown: 0, 60, 300, 1800, 3600, then 14400 seconds. IP limit: 5 sent SMS / 60 minutes.
- `SensitiveDataMasker` runs before HTTP logs are stored. Phones become `+7999***4567`, secrets become `[REDACTED]`.
- Domain events write `audit_logs` through `AuditLogger`.
- `telemetry:export-http-logs` inserts JSONEachRow into ClickHouse, then deletes exported PostgreSQL rows.

## Do not

- Log raw OTP codes, tokens, or full phone numbers in HTTP buffers.
- Reset phone SMS counters just because the user entered the test code `0000`.
