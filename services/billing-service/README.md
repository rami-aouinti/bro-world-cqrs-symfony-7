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

The first version uses one issuer and one global number series. Use the same seller throughout an installation. The DBAL write repository serializes issuance through an InnoDB series row and commits the snapshot, number and `billing.invoice.issued.v1` outbox entry together. Read handlers query the committed projection of the invoice table through a separate read port. Outbox rows contain identifiers and issuance metadata.

The existing `OrderPaid` contract carries the order ID, delivery address and payment time. The Order invoice-request workflow below supplies a complete snapshot for asynchronous issuance. The admin endpoint trusts its operator to verify the payment and snapshot before submitting. Fiscal rules, DATEV and electronic invoicing are future work.

After rebuilding, apply the Billing migration using the startup command above. Verify matching replays, changed-snapshot conflicts, concurrent submissions and owner isolation against MySQL. The unit suite includes calculation and replay-fingerprint coverage.

## PDF archive

The optional `billing-documents` profile runs a Gotenberg renderer and a Billing worker. The migration queues previously issued invoices. New invoices enter the queue in their issuance transaction. The worker retries failed items after at least a minute. It uses a stable object key, conditional S3 create, and a stored SHA-256 checksum. The download checks ownership and the checksum before returning bytes. A pending PDF returns 503 with `Retry-After`.

1. Set `BILLING_S3_ACCESS_KEY` and `BILLING_S3_SECRET_KEY` in `.env.microservices`. Provision the private `billing-invoices` bucket in RustFS and grant object GET and PUT on `invoices/*` and permission to distinguish missing keys from access errors. Configure `BILLING_S3_BUCKET`, `BILLING_S3_ENDPOINT` and `BILLING_S3_REGION` if needed. The endpoint must support conditional object creation with `If-None-Match: *`. Use a bucket policy that prevents unauthorized replacement and deletion.
2. Run `bash scripts/platform-billing-up.sh` to build Billing and apply the migration. Start the existing RustFS `media` profile if using the local endpoint.
3. Run `dc --profile billing --profile billing-documents up -d billing-pdf-renderer billing-document-worker` with the `dc` helper above. Download via `GET /api/billing/invoices/{orderId}/pdf` using the customer's token.

The renderer produces an English A4 PDF from the immutable snapshot. The invoice outbox remains independent of the document queue. PDF readiness is stored in MySQL. Notification integration can build on it.

## RabbitMQ integration events

Apply the latest Billing migrations before starting the rebuilt API, document
worker and optional outbox relay. For an existing installation, stop the old
document worker before migration and recreate it afterwards so every new archive
uses the transactional document-ready event.

```bash
dc --profile billing --profile billing-documents stop billing-document-worker
bash scripts/platform-billing-up.sh
dc --profile billing --profile billing-events up -d billing-outbox
# If PDF archival is configured:
dc --profile billing --profile billing-documents up -d billing-pdf-renderer billing-document-worker
```

The `billing_events` topic exchange routes `billing.invoice.issued.v1` and
`billing.invoice.document_ready.v1` to the durable
`billing_integration_events` queue. Existing ready documents are backfilled.
The relay records publication only after broker confirmation. Delivery is
at least once. Consumers should deduplicate using the stable event UUID
carried in the contract and AMQP message ID. Consumers should handle each
event independently. Payloads contain identifiers, the invoice number and
a timestamp. The customer-requested email flow is documented below.

## Issue a paid Order invoice asynchronously

Rebuild Order and Billing and recreate the Order API and
`order-integration-outbox` process. Declare the updated transport topology
before accepting requests, then start the Billing consumer.

```bash
dc --profile commerce run --rm order-migrate
dc --profile billing --profile billing-events up -d billing-order-worker
```

With a platform admin token, send
`PUT /api/orders/admin/{orderId}/invoice-request` with `seller`, `buyer`
and `lines` in the same format as the Billing invoice snapshot. Order takes
currency, ownership and the expected gross total from its paid order record.
It validates the snapshot and returns 202 after persisting the request in its
outbox. Replaying a matching request is safe. Unpaid orders or a different
snapshot for an already submitted order return 409. Billing revalidates the
versioned `order.ready_for_invoicing.v1` message and invokes the existing
idempotent issuance command. Terminal failures go to
`billing_order_invoice_failures`.

Checkout's delivery address and price data do not establish billing
addresses or tax treatment. An administrator supplies these fields for this
increment, including when invoicing a previously paid order. Use this flow
or the direct Billing admin API consistently for each order. Restrict
access to Order storage and Billing's RabbitMQ queues since this integration
carries billing parties.

## Request an invoice email

`POST /api/billing/invoices/{id}/email` is available for an owned invoice
with an archived PDF. The Store exposes it in **My invoices**. The request
uses the verified email claim from the customer's Keycloak session. It queues
one email per invoice and repeated requests return the same acceptance status.
The email contains a link to the authenticated Store profile.

Rebuild and recreate Billing, its outbox worker, Notification and Shop.
Start the existing SMTP worker and the invoice event consumer:

```bash
dc --profile notification --profile billing-notifications up -d notification-worker notification-invoice-worker
```

Set `NOTIFICATION_SHOP_ORIGIN` to the public Store origin when it differs from
`http://localhost:5173`. Use Mailpit to verify local delivery. Billing removes
the recipient from its published outbox payload after the broker confirms the
message. Restrict broker access to the invoice email queue and the failure
queue, which can retain recipient data. The event UUID deduplicates SMTP jobs.

## Credit notes

Rebuild and migrate Billing. A platform administrator can issue an
immutable credit note using
`PUT /api/billing/admin/invoices/{invoiceId}/credit-notes/{creditNoteId}`.
Use a stable UUID for the credit note request, and supply for example
`{"reason":"Returned product","lines":[{"line":1,"net_minor":500}]}`.
The line index starts at 1 in the original invoice snapshot. Amounts are
positive credit amounts in minor currency units. Crediting all remaining
amounts issues a full credit. Billing uses the original VAT rates and
allocates the difference between the cumulative rounded tax before and
after each credit, so partial credits reconcile with the original tax.
A matching replay returns the existing note. Changed requests or credits
above the remaining line balance return 409.

The customer can read an issued note via
`GET /api/billing/invoices/{invoiceId}/credit-notes/{creditNoteId}`.
Billing checks ownership against the original invoice. This increment records
the accounting adjustment in Billing. Payment refunds, Returns automation,
credit note PDF and Store presentation require separate integration.

### Reconcile a confirmed Payment refund

Send the same credit note payload to
`PUT /api/billing/admin/invoices/{invoiceId}/return-credits/{returnId}`
or enter the refunded return ID in the Admin credit note form.
Returns must confirm a non-zero refund for the invoice's order and supply the
Payment version. Match the return to the original invoice lines explicitly.
Billing checks the calculated gross total and currency against the confirmed
refund inside the credit transaction. The return ID derives a stable credit
note ID and is recorded with the Payment version. This workflow records an
existing refund. Initiate the actual refund through Returns.
