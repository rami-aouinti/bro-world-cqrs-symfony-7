# Billing & Invoicing Service

Status: foundation only. Symfony 7.4 / PHP 8.4 / MySQL 8.0.33 / Broadway / Shared Core / Messenger CQRS. Business capabilities listed below are planned, not implemented.

## Architecture

Domain: event-sourced Probe aggregate and serializable ProbeRecorded event. Application: RecordProbe command and GetProbe query, handlers registered by SharedCoreBundle on separate Messenger buses. Infrastructure: Broadway DBAL event store and synchronous SQL read projection in one transaction. UI: secured REST controller. The probe is technical, not a business entity. No cross-service database access. No external messaging, production business writes or automatic integrations yet.

## Local startup

From repository root, after core platform startup:

```bash
bash scripts/platform-billing-up.sh
```

Profile: billing. Database: billing_db. Persistent volume and generated credentials in .env.microservices. The shared runtime Dockerfile builds the service using its own Composer lock. Composer package metadata is inherited from the current platform template to retain a valid lock; rename it when refreshing the lock deliberately.

```bash
dc() { docker compose --env-file .env.microservices -f compose.microservices.yaml "$@"; }
dc --profile billing ps
dc exec -T billing-service curl -fsS http://127.0.0.1:8080/health/live
dc exec -T billing-service curl -fsS http://127.0.0.1:8080/health/ready
bash scripts/enterprise-service-qa.sh billing
```

Shared health checks: liveness reports PHP/service identity; readiness checks database connectivity, not all external dependencies. API via Kong: GET/PUT /api/billing/admin/probes/{uuid}; only platform.admin token allowed; PUT is idempotent, GET returns 404 if absent. This is a technical CQRS smoke endpoint; never send customer or financial data. Current introspection uses existing user-api client; dedicated service identities/scopes must precede production use.

## Business roadmap

- Invoice aggregate.
- immutable issued invoice and line snapshots.
- decimal-safe money and tax rounding.
- concurrent legal number sequences per issuer.
- B2B/B2C and country-specific VAT.
- credit notes and corrections.
- PDF generation and RustFS immutable archive.
- customer-owned download.
- accounting and DATEV exports.
- notification delivery.
- ZUGFeRD/XRechnung validation and legal review.

## Integration design

Use versioned integration events, transactional outbox/inbox and idempotent consumers. Keep authoritative data with its owning bounded context. Define business commands, aggregates, invariants, value objects, read models, authorization, error contracts and retention before enabling business endpoints. No automatic connections to existing services in this scaffold. Future event contracts and exact status transitions must be agreed before integration.

## Quality and operations

Unit tests for event recording and invalid UUID. PHPStan level 1, PHP/YAML lint and Composer validation via shared QA script. Logs use shared Monolog configuration. Future business contract/integration tests, metrics, k6 workloads, alerts and dashboards must be added alongside real use cases. Runtime validation is required. Broadway dependencies are abandoned upstream; migration strategy should be tracked.
