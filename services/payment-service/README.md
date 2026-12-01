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
