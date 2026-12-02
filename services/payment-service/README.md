# Payment Service

Symfony 7.4 / PHP 8.4 / MySQL. Local simulation only; no real funds or card data.

## Contract
- GET /api/payments/{order UUID}: owner-only, Keycloak bearer token.
- GET /api/payments/admin?limit=20&offset=0&status=authorized: platform admin only.
- PUT /api/payments/internal/{order UUID}: existing machine bearer token and X-Commerce-Secret; not routed through public Kong.
- Internal body: cents (positive integer minor units), currency (EUR/USD/GBP), owner_hash (SHA-256), choice (approve/decline).
- Identical retries return the stored decision; changed amount, currency, owner or choice returns 409. Malformed input returns 400, DB failures 503.

## Persistence and events
PaymentRequest validates the domain input. PaymentStore writes the decision and a versioned outbox event in one DB transaction. A stable UUID and primary key prevent duplicate event rows. The outbox contains no owner hash or card data. Retrying an existing pre-migration payment can populate its event. Existing records are otherwise not backfilled.

The outbox is durable storage only: no relay or broker consumer is implemented yet. Do not treat it as delivered integration events or full event sourcing. The Order Service still uses its existing synchronous checkout contract.

## Local verification
From the repository root, start the platform using its existing scripts, then:
```sh
docker compose -f compose.microservices.yaml exec payment-service php bin/console doctrine:migrations:migrate --no-interaction
docker compose -f compose.microservices.yaml exec payment-service php bin/console lint:container
```
In a development installation with Composer dev dependencies, run `cd services/payment-service && composer test`.

## Remaining production work
Provider adapter, signed webhooks, capture/refund and reconciliation, dedicated service identity, outbox relay with broker confirms and consumer inbox, database integration/concurrency tests, metrics and alerting. Real payments require provider-side idempotency, security review and applicable PCI controls. Never store raw card numbers or CVV.

## Lifecycle and event history
Migration 20261201212000 backfills the original authorization/decline event. The lifecycle aggregate replays ordered events and enforces transitions. Writes update the synchronous read projection, event stream, operation receipt and outbox atomically under a row lock. Original authorization retries return the original decision even after subsequent operations.

Internal POST /api/payments/internal/{order UUID}/{capture|cancel|refund} requires the existing bearer token, X-Commerce-Secret and a UUID Idempotency-Key. Capture is full; refund accepts {"cents": 100} and supports partial/full refunds; cancel voids authorization. These are simulated operations, not money transfers. These routes are not exposed through Kong. The Order Service has not yet been changed to automatically capture or compensate; use these routes only for isolated development testing until that integration is implemented. No broker relay yet. The initial authorization still uses the legacy write path; the lifecycle is event-replayed, not a fully event-sourced payment system.

Use --env-file .env.microservices --profile commerce with all compose commands, or bash scripts/platform-commerce-up.sh.

## Delivery and checkout capture
The payment-outbox worker publishes durable payment events through Symfony Messenger AMQP with publisher confirmations. The order-payment-consumer stores an idempotent audit receipt in order_payment_inbox; this consumer deliberately does not mutate order status and tolerates out-of-order arrival. Transport uses Messenger's native PHP serialization on the trusted internal RabbitMQ network; do not expose broker access to untrusted publishers. Delivery is at least once. Failed handler messages are retried five times then moved to payment_failed. A poison outbox row blocks the relay and requires operator investigation.

Checkout now captures after inventory confirmation and before marking the order paid, using a stable operation UUID for retries. Existing paid orders are not retroactively captured. Failure after inventory confirmation leaves the order authorized for retry; automatic compensation for permanent capture failure is not implemented. Stop the commerce services before schema changes in a production rollout.

```sh
bash scripts/platform-commerce-up.sh
docker compose --env-file .env.microservices -f compose.microservices.yaml --profile commerce logs --tail=100 payment-outbox order-payment-consumer
docker compose --env-file .env.microservices -f compose.microservices.yaml --profile commerce exec payment-service php bin/console app:payment:outbox --status
docker compose --env-file .env.microservices -f compose.microservices.yaml --profile commerce exec order-service php bin/console messenger:failed:show --transport=payment_failed
```

## Sandbox provider and operations tooling
The checkout remains simulated. Stripe and PayPal adapters offer **read-only sandbox inspection**; no authorization, capture, refund or customer payment flow is sent to external providers. Supply optional credentials in .env.microservices (never commit them). Use app:payment:provider:inspect stripe pi_... or paypal ORDER_ID inside payment-service.
Set PAYMENT_SANDBOX_WEBHOOKS=1 and provider-specific webhook secrets/ID to accept signed sandbox webhook POSTs via Kong at /api/payments/webhooks/stripe or /paypal. The inbox retains only IDs, type, raw-body hash and receipt time; it does not change order or payment state. Use a public HTTPS endpoint only in a controlled sandbox; default is disabled.
Run app:payment:reconcile to compare payment projections against event history (read-only, not a financial settlement reconciliation; run against quiescent data to avoid transient discrepancies). The internal /api/payments/metrics endpoint returns Prometheus text and requires X-Commerce-Secret. It is not routed by Kong. Configure your internal scraper with that header; no Grafana or OpenTelemetry stack is deployed by this change.
The React admin offers filtering, pagination and read-only details. scripts/payment-load.js is a read-only k6 benchmark requiring an admin test token. Run k6 run scripts/payment-load.js after starting the platform. Production image excludes PHPUnit; use the development dependencies or the Docker toolchain stage to run tests.
Permanent checkout capture errors still need operator recovery: inventory does not support reversing confirmed reservations. No automatic inventory restock is performed. Existing paid orders remain unchanged.

## Checkout recovery worker

`scripts/platform-commerce-up.sh` rebuilds Inventory alongside Commerce and
starts `order-checkout-recovery`. Once payment has been explicitly selected,
the recovery worker retries unfinished orders with the original operation
identifiers. The authoritative Payment record determines the next step.

- Captured, matching amount and currency → finish the order and enqueue one
  `order.paid.v1`.
- Cancelled or declined with zero captured → idempotently reverse each stock
  reservation already recorded by Order and release the coupon.
- Unavailable, authorized, refunded or otherwise ambiguous → retain the order
  for recovery or investigation. No stock reversal follows an ambiguous read.

The Order admin detail shows the last recovery stage, the number of failed
attempts and the next retry date. The new internal Payment read matches the
order owner and requires the Commerce secret. It stays behind the internal
network. Activation still uses the simulated provider.
