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
