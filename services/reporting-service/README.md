# Reporting & Analytics Service

Symfony 7.4 / PHP 8.4 / MySQL 8.0.33 / Shared Core / Messenger CQRS. Reports show daily gross captures, refunds and net payment amounts by currency.

## Architecture

Domain: event-sourced Probe aggregate and serializable ProbeRecorded event. Application: RecordProbe command and GetProbe query, handlers registered by SharedCoreBundle on separate Messenger buses. Infrastructure: Broadway DBAL event store and synchronous SQL read projection in one transaction. UI: secured REST controller. The probe is technical, not a business entity. No cross-service database access. Reporting receives capture and refund events from Payment through RabbitMQ.

## Local startup

From repository root, after core platform startup:

```bash
bash scripts/platform-reporting-up.sh
```

Profile: reporting. Database: reporting_db. Persistent volume and generated credentials in .env.microservices. The shared runtime Dockerfile builds the service using its own Composer lock. Composer package metadata is inherited from the current platform template to retain a valid lock; rename it when refreshing the lock deliberately.

```bash
dc() { docker compose --env-file .env.microservices -f compose.microservices.yaml "$@"; }
dc --profile reporting ps
dc exec -T reporting-service curl -fsS http://127.0.0.1:8080/health/live
dc exec -T reporting-service curl -fsS http://127.0.0.1:8080/health/ready
bash scripts/enterprise-service-qa.sh reporting
```

Shared health checks: liveness reports PHP/service identity; readiness checks database connectivity, not all external dependencies. API via Kong: GET/PUT /api/reporting/admin/probes/{uuid}; only platform.admin token allowed; PUT is idempotent, GET returns 404 if absent. This is a technical CQRS smoke endpoint; never send customer or financial data. Current introspection uses existing user-api client; dedicated service identities/scopes must precede production use.

## Daily payment summary

Use a platform admin bearer token with the Kong endpoint:

```bash
curl -fsS -H "Authorization: Bearer ${TOKEN}" \
  'http://localhost:8100/api/reporting/admin/payments/summary?from=2026-12-01&to=2027-01-01'
```

Dates use UTC. `from` is inclusive, `to` is exclusive, and the maximum range is 366 days.
Each group contains the gross capture amount (`amountMinor`), `captureCount`, `refundedMinor`,
`refundCount` and `netMinor` (captures minus refunds). Amounts are decimal strings in minor units.
A refund is counted on the date it occurs. A refund-only day can have a negative net amount.
`latestIngestedAt` is global and nullable. Use worker and queue telemetry to assess processing lag.

The RabbitMQ queue `reporting_payment_captures` binds to `payment.captured.v1`, `payment.partially_refunded.v1` and `payment.refunded.v1` on
`payment_events`. The startup script provisions the binding and starts the consumer.
Provision the queue before generating captures or refunds in a new environment. RabbitMQ delivers messages
published while the binding exists. Historical movements require a controlled replay from Payment.

The movement fact doubles as the transactional inbox. An identical delivery is acknowledged
without changing the daily totals. A changed payload for the same event ID or a second event ID
for the same order/version fails processing. Check the number of failed deliveries with:

```bash
dc exec -T reporting-service php bin/console messenger:stats reporting_failed
```

To reconstruct daily totals from the retained facts, stop the Reporting consumer and execute this
transaction in `reporting_db`. Restart the consumer after the transaction commits.

```sql
START TRANSACTION;
DELETE FROM reporting_daily_capture;
INSERT INTO reporting_daily_capture
    (day_utc, currency, amount_minor, capture_count, refunded_minor, refund_count)
SELECT DATE(occurred_at), currency,
       SUM(CASE WHEN status = 'captured' THEN amount_minor ELSE 0 END),
       SUM(status = 'captured'),
       SUM(CASE WHEN status <> 'captured' THEN amount_minor ELSE 0 END),
       SUM(status <> 'captured')
FROM reporting_payment_capture
GROUP BY DATE(occurred_at), currency;
COMMIT;
```

## Business roadmap

- Invoice and credit note figures, order statistics.
- Monthly and yearly summaries, geography and period comparisons.
- Product, brand and category rankings, average basket and conversion.
- Margins using purchase-cost snapshots.
- CSV/XLSX/PDF exports, scheduled reports and interactive admin dashboards.

## Quality and operations

Unit tests cover the technical probe, payment movement validation and date range validation. The MySQL projection tests run when `REPORTING_TEST_DATABASE_URL` points to a MySQL test database. They use connection-local temporary tables. PHPStan level 1, PHP/YAML lint and Composer validation via shared QA script. Logs use shared Monolog configuration. Future business contract/integration tests, metrics, k6 workloads, alerts and dashboards must be added alongside real use cases. Runtime validation is required. Broadway dependencies are abandoned upstream; migration strategy should be tracked.

## Replay and reconcile historical payments

Build and deploy the current Payment and Reporting images before using these commands.
Run `bash scripts/platform-reporting-up.sh` to apply Reporting migrations and start the consumer.
Choose a closed UTC period up to 366 days. Wait for the Payment outbox and Reporting consumer
to catch up before comparing two snapshots.

```bash
bash scripts/platform-reporting-reconcile.sh 2026-12-01 2027-01-01
dc exec -T payment-service php bin/console app:payment:reporting 2026-12-01 2027-01-01 --replay --limit=100
```

Continue with `--after=<nextCursor>` until `nextCursor` is null. A failed batch can be rerun
with the same cursor. The replay uses the original published outbox payloads and event IDs
and publishes through the dedicated `reporting_payment_history` exchange. It leaves outbox
publication state intact and delivers only to the Reporting queue. Pending events still
follow the normal publisher. Keep the date range fixed for every page.

Run reconciliation again after consumption. It compares daily Payment event-history totals
with the Reporting projection, including gross, refunded and net amounts and counts per
currency. Exit code 1 means the snapshots differ and prints the affected rows.
Matching totals do not prove event-by-event equality. Payment history that has no
published outbox payload is visible in the comparison and cannot be recovered by this replay.
