# Billing & Invoicing Service

Symfony 7.4 / PHP 8.4 / MySQL 8.0.33 / Shared Core / Messenger CQRS. Billing issues and exposes immutable invoice snapshots for an initial invoice per order. Broadway remains in the technical probe.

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

## Issue and read an initial invoice

- `PUT /api/billing/admin/invoices/{orderId}` accepts a complete snapshot from a trusted platform administrator. Use a confirmed paid order and the actual billing parties. The order UUID is also the initial invoice UUID. A matching replay returns the existing invoice with HTTP 200. Conflicting data returns 409.
- `GET /api/billing/invoices/{id}` returns the authenticated customer's invoice. An unknown invoice or a different owner returns 404.
- `GET /api/billing/invoices?before={id}` lists up to 25 invoices using the returned `next_before` cursor. Omit the cursor for the first page.

The OpenAPI request schema is in `infrastructure/platform/swagger/specs/billing.json`. Set `owner_hash` to the same SHA-256 of issuer, newline and subject used by Order. Supply the seller and buyer, the currency, the lines and the confirmed `expected_gross_minor`. Each line's `net_minor` is the net amount for its entire quantity after discounts. Include shipping as a separate line when applicable. The caller supplies the tax rate in basis points. Billing rounds tax half up per line using integer arithmetic and rejects inconsistent gross totals. Country and currency codes are validated for shape. Jurisdiction rules and exemptions require a separate tax policy.

The first version uses one issuer and one global number series. Use the same seller throughout an installation. The DBAL write repository serializes issuance through an InnoDB series row and commits the snapshot, number and `billing.invoice.issued.v1` outbox entry together. Read handlers query the committed projection of the invoice table through a separate read port. Outbox rows contain identifiers and issuance metadata. A relay will need to publish them before any worker can consume them.

The existing `OrderPaid` contract carries the order ID, delivery address and payment time. Automatic issuance requires a versioned upstream contract with the owner, billing data and amounts. The admin endpoint trusts its operator to verify the payment and snapshot before submitting. PDF/RustFS, credit notes, Notification, fiscal rules, DATEV and electronic invoicing are future work.

After rebuilding, apply the Billing migration using the startup command above. Verify matching replays, changed-snapshot conflicts, concurrent submissions and owner isolation against MySQL. The unit suite includes calculation and replay-fingerprint coverage.
