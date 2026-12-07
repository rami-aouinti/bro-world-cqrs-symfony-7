# SMS governance foundation

Live SMS remains disabled. No transport or worker is wired to the reservation ledger yet.

Consent records are purpose-specific and default to denial. Callers must supply keyed HMAC-SHA256 identifiers, not raw numbers or unkeyed phone hashes. A trusted authenticated consent API and key management are required before wiring this repository.

Quota reservations are global, use UTC day/month windows, and use integer millionths of a single configured billing currency. Production pricing must conservatively include all segments, fees and taxes. Reservations are atomic and deliberately never refunded or retried in this foundation. A reservation is not a delivery authorization. Reconciliation, provider reference recording, receipt validation, metrics, and integration tests remain required before live activation.

Do not deploy the migration until CI and MySQL concurrency tests have passed.

## Administration and rollout safety

The admin lookup and revocation endpoints require ROLE_PLATFORM_ADMIN. Phone numbers are submitted in JSON bodies, never URLs. Disable request-body logging for these endpoints. Grants are intentionally not exposed; a verified evidence workflow is still required.

Set NOTIFICATION_SMS_IDENTITY_SECRET using a securely generated 32-byte random key encoded as 64 hexadecimal characters. Store it in the production secret configuration, never Git, logs, or shell history. Keep a protected backup. Do not rotate it without a planned identity migration: existing pseudonymous consent records would otherwise become unreachable.

Before deploying, run notification QA, frontend tests and build, MySQL migration and concurrency tests, and promtool checks. The provisioned Grafana dashboard UID is sms-governance. Prometheus evaluates the SMS alert rules but does not deliver alerts without a configured notification channel. Live dispatch remains locked; provider webhooks are not publicly exposed. The reconciliation command is manual unless separately scheduled.
