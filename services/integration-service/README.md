# Integration Service — foundation

Symfony 7.4 / PHP 8.4, isolated MySQL database, shared Keycloak security and Kong routing.
GET /api/integration/admin/connectors requires ROLE_PLATFORM_ADMIN. All six entries are explicitly planned capabilities, not live adapters.
Connections can now be created and listed; Shopware OAuth client credentials can be tested. Durable asynchronous connection-probe jobs are supported.

Next: update/delete/activation, audit, connector adapters for data sync, durable job processing, mapping and idempotent domain commands. No direct writes into other services' databases.

## Connection framework
Set INTEGRATION_CREDENTIAL_KEY to 64 hexadecimal characters (32 random bytes); back it up securely. Set INTEGRATION_ALLOWED_HOSTS to comma-separated public HTTPS hostnames. No redirects, proxies, private IPs or arbitrary ports are permitted. DNS is pinned for the outbound request. Keep debug disabled. The key must remain stable; rotation is not implemented.

- GET /api/integration/admin/connections
- POST /api/integration/admin/connections with name, connector=shopware, endpoint (HTTPS origin), credentials {client_id,client_secret}
- POST /api/integration/admin/connections/{id}/test

The test checks OAuth token acquisition only, not product or order permissions. Secrets and tokens are never returned by these endpoints. New connections are disabled until activation is implemented. No real data synchronization is performed.

## Durable job engine (first slice)
POST /api/integration/admin/jobs with Idempotency-Key header and JSON {connection_id,operation:"connection.probe"} returns 202. GET /api/integration/admin/jobs and GET /api/integration/admin/jobs/{id} show state. POST /api/integration/admin/jobs/{id}/replay requeues a failed job.
The worker uses MySQL FOR UPDATE SKIP LOCKED, 120s lease and token fencing, five attempts with exponential backoff, and sanitized failures. The same idempotency key per connection returns the existing job. Only read-only OAuth probes are allowed, even for disabled connections; no product import or external data write yet. MySQL is the authoritative durable queue for this slice; RabbitMQ wakeups, outbox/inbox, mapping and checkpoints remain future work. Run migrations before starting integration-worker.

## Shopware catalog preview
Queue operation products.preview using the existing jobs endpoint and a fresh Idempotency-Key. The worker requests at most four pages of 25 products via Shopware Admin API, validates and maps external IDs/SKU/name/stock/active/updated_at, deduplicates by external ID, and stores the result atomically with the job lease token. GET /api/integration/admin/jobs/{id} returns result with valid/invalid counts, pages, possibly_truncated and mapped items. This is a bounded read-only dry run, not full/delta sync. No catalog writes, price conversion, RabbitMQ or checkpoints yet. Use a Shopware integration with product read permission. Explicit previews are permitted on disabled connections, like probes.

## Event-driven job lifecycle
The shared enterprise outbox is written in the same DB transaction as enqueue, claim, completion/retry, terminal lease expiry and manual replay. Each job has a monotonic event_version. The existing shared RecordChanged contract is published by integration-outbox on RabbitMQ exchange enterprise_events with routing key enterprise.integration.record_changed.v1. Publisher confirms are enabled by the existing transport configuration. Delivery is at least once: downstream consumers must deduplicate eventId and tolerate out-of-order versions. No credentials or product data are included. Existing jobs are not backfilled. Run migrations before starting integration-service, integration-worker and integration-outbox. Inspect pending events with SELECT COUNT(*) FROM enterprise_outbox WHERE published_at IS NULL. No downstream catalog writes or integration-specific inbox consumer yet; checkpoint/full/delta sync remain pending.

## Resumable catalog staging
Queue products.stage with a new Idempotency-Key. The worker persists each page and its checkpoint atomically, guarded by a live lease token, renewing the lease after every page. External IDs are unique per job; failed job replay resumes at its last committed page. GET /api/integration/admin/jobs/{id}/staged-products?page=1 lists up to 50 mapped records and progress. Maximum 1000 source pages of 25; reaching the cap without a short page fails rather than declaring completion. Staging is read-only toward Shopware and does not change Bro World catalog. Offset pagination sorted by ID is not a consistent snapshot if the source changes during a scan; delta sync, cross-job external ID links, retention, and downstream inbox/import remain pending. Explicit staging can run for disabled connections, like preview. Run migration before worker restart.

## Explicit draft import
POST /api/integration/admin/jobs/{id}/staged-products/{externalId}/import with JSON {cents,currency,description}. Only completed successful staging jobs qualify. An administrator supplies a positive price, supported currency and description; no invented defaults. Requests are create-only per connection/external ID. integration-import-outbox publishes ProductImportRequested through RabbitMQ; catalog-integration-consumer writes a draft via the Product aggregate and ProductStore in the same transaction as the permanent identity/inbox row. A deterministic UUID and fingerprint make redelivery safe. Import status published means broker accepted the request, not catalog creation confirmed. No automatic publication, stock changes, updates or delta sync. SKU checking covers imported products atomically and existing projected products, not concurrent manual unprojected writes. No bulk import, acknowledgement event or replay of rejected imports yet. Run both service migrations and rebuild both images before starting workers.

## Batch requests and import tracking
POST /api/integration/admin/jobs/{id}/imports with {"items":[{"external_id":"...","cents":7999,"currency":"EUR","description":"..."}]} accepts 1–50 explicit draft import requests. Each item commits independently; repeat the batch safely with the same data. The response distinguishes queued/published/rejected per item; a database failure can interrupt the batch after some commits. GET /api/integration/admin/imports?page=1 lists broker publication status. GET /api/catalog/integrations/imports/{eventId} (platform admin) confirms a committed catalog mapping, or returns not_confirmed (not a failure verdict). The catalog projection may still lag. No asynchronous acknowledgement event, automatic failed-import reconciliation, or stock/price updates yet. Never purge billing queues merely because they have no registered consumers; check worker configuration and bindings first.
