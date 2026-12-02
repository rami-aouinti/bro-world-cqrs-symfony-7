# Returns & Refunds Service

Status: technical foundation and internal RMA command/query persistence. Symfony 7.4 / PHP 8.4 / MySQL 8.0.33 / Broadway / Shared Core / Messenger CQRS. The API supports customer return requests and administrative decisions.

## Architecture

Domain: event-sourced Probe aggregate and serializable ProbeRecorded event. Application: RecordProbe command and GetProbe query, handlers registered by SharedCoreBundle on separate Messenger buses. Infrastructure: Broadway DBAL event store and synchronous SQL read projection in one transaction. UI: secured REST controller. The probe is technical, not a business entity. No cross-service database access. No external messaging, production business writes or automatic integrations yet.

## Local startup

From repository root, after core platform and the Commerce profile are running. Rebuild `order-service` to enable the eligibility route before creating a return:

```bash
bash scripts/platform-returns-up.sh
```

Profile: returns. Database: returns_db. Persistent volume and generated credentials in .env.microservices. The shared runtime Dockerfile builds the service using its own Composer lock. Composer package metadata is inherited from the current platform template to retain a valid lock; rename it when refreshing the lock deliberately.

```bash
dc() { docker compose --env-file .env.microservices -f compose.microservices.yaml "$@"; }
dc --profile returns ps
dc exec -T returns-service curl -fsS http://127.0.0.1:8080/health/live
dc exec -T returns-service curl -fsS http://127.0.0.1:8080/health/ready
bash scripts/enterprise-service-qa.sh returns
```

Shared health checks: liveness reports PHP/service identity; readiness checks database connectivity, not all external dependencies. API via Kong: GET/PUT /api/returns/admin/probes/{uuid}; only platform.admin token allowed; PUT is idempotent, GET returns 404 if absent. This is a technical CQRS smoke endpoint; never send customer or financial data. Current introspection uses existing user-api client; dedicated service identities/scopes must precede production use.

## Business roadmap

- Implemented in the domain: `ReturnRequest` with unique order line references, positive quantities and a single administrative decision. Approval and rejection record the actor and decision time. Rejection requires a reason.
- Implemented internally: `RequestReturn`, `DecideReturn` and `GetReturn` handlers backed by MySQL. Customer HTTP endpoints and the admin decision endpoint are available.
- full/partial return eligibility and quantity validation.
- admin authorization.
- return label provider.
- Final inspection and quantities per line implemented. Shipment tracking and return labels are pending.
- idempotent partial refund via Payment.
- inventory disposition and restocking.
- credit note via Billing.
- customer timeline and compensation.

## RMA API

- Customer `PUT /api/returns/requests/{uuid}` opens a return with `order_id`, `reason` and `lines` containing `order_line_id` and `quantity`.
- Customer `GET /api/returns/requests/{uuid}` reads the dossier.
- Customer `GET /api/returns/requests/order/{uuid}` lists the authenticated customer’s returns for the order. The Store shows this history in the order detail. The Admin Returns page handles decisions, inspection, allocation and refund execution.
- Admin `GET /api/returns/admin/requests` lists requests newest first. Optional filters are `status`, `limit` (1–100, default 25) and `offset` (0–100000, default 0). The response contains `items` and `next_offset`.
- Admin `GET /api/returns/admin/requests/{uuid}` reads the return lines and recorded decision.
- Admin `PUT /api/returns/admin/requests/{uuid}/decision` accepts `approved` or `rejected` in `status`. A rejection requires `reason`.
- Admin `PUT /api/returns/admin/requests/{uuid}/inspection` finalizes the inspection of an approved return. Send every requested line with `order_line_id`, `received_quantity` and `accepted_quantity`. A missing item can be recorded with zero received. Rejected quantity is calculated as received minus accepted. The original requested quantities remain reserved after inspection.

Order checks the bearer token against the owner of the order and returns the original line quantities to Returns. A paid and delivered order is eligible. Line references use the product identifiers in the checkout snapshot, including the bundle identifier for bundles. The return window and item-specific policies are pending.

## RMA persistence

`RequestReturn` takes the owner's identity and ordered quantities from a trusted Order adapter. The HTTP layer must derive those values from authenticated identity and Order data. A transaction serializes changes per order, checks quantities reserved by pending and approved returns, and stores the request and its lines. The request UUID is the creation idempotency key and resubmitting it with different business data yields a conflict. Rejection releases the reserved quantities. `GetReturn` filters by owner before reading the lines.

## Refund calculation

`RefundCalculator` estimates a refund in integer cents from the captured order amount, original line prices and quantities, the inspected quantities accepted for this return and the quantities allocated to prior refunds. It allocates the order-level discount proportionally across lines in a stable order and distributes remainder cents across units. Returning all units across several refunds therefore allocates the full captured amount once. This calculation assumes the captured amount covers the supplied order lines and already includes all order-level discounts. The internal AllocateRefund command persists one allocation per inspected RMA, under the order lock. Replaying a command with the same pricing snapshot is idempotent. An administrator can run the allocation with `PUT /api/returns/admin/requests/{uuid}/refund-allocation`. It reads the original order items and captured payment using the administrator bearer token. Order and Payment must agree on amount and currency. The admin detail exposes the allocation. An administrator executes the stored allocation with `PUT /api/returns/admin/requests/{uuid}/refund`. Payment receives a stable operation ID derived from the RMA UUID. The admin detail shows the confirmation timestamp and Payment version. On a timeout or temporary storage error, retry the same RMA. A zero allocation is confirmed locally. Payment currently uses its simulated lifecycle.

## Integration design

Use versioned integration events, transactional outbox/inbox and idempotent consumers. Keep authoritative data with its owning bounded context. Define business commands, aggregates, invariants, value objects, read models, authorization, error contracts and retention before enabling business endpoints. No automatic connections to existing services in this scaffold. Future event contracts and exact status transitions must be agreed before integration.

## Quality and operations

Unit tests for event recording and invalid UUID. PHPStan level 1, PHP/YAML lint and Composer validation via shared QA script. Logs use shared Monolog configuration. Future business contract/integration tests, metrics, k6 workloads, alerts and dashboards must be added alongside real use cases. Runtime validation is required. Broadway dependencies are abandoned upstream; migration strategy should be tracked.
