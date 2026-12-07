# SMS governance foundation

Live SMS remains disabled. No transport or worker is wired to the reservation ledger yet.

Consent records are purpose-specific and default to denial. Callers must supply keyed HMAC-SHA256 identifiers, not raw numbers or unkeyed phone hashes. A trusted authenticated consent API and key management are required before wiring this repository.

Quota reservations are global, use UTC day/month windows, and use integer millionths of a single configured billing currency. Production pricing must conservatively include all segments, fees and taxes. Reservations are atomic and deliberately never refunded or retried in this foundation. A reservation is not a delivery authorization. Reconciliation, provider reference recording, receipt validation, metrics, and integration tests remain required before live activation.

Do not deploy the migration until CI and MySQL concurrency tests have passed.