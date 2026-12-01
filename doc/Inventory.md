# Inventory — Bounded Context

Catalogue owns product information; Inventory owns stock. Both contexts share a physical MySQL event store in this modular monolith but use different aggregate IDs (UUIDv5 for inventory). Inventory subscribes to Catalog ProductCreated and ProductArchived through its own RabbitMQ queue. This is a deliberately coupled domain-event contract, not yet a separately versioned integration-event contract or independent deployment. Inventory uses its own outbox, projection and inbox. Broadway unique stream positions protect concurrent writes. Reserve and finalization are idempotent by reservation UUID; receive is not HTTP-idempotent. Closing blocks new stock receipts/reservations but permits finalization of existing reservations. No stock expiration or saga yet.

## Installation

Stop API and all workers before updating; never stop MySQL tmpfs. Build images if not yet built for Advanced CQRS.

```bash
alias dc='docker compose -f docker-compose.yml -f etc/dev/docker-compose.yml'
dc stop nginx workers_events workers_users catalog_outbox
git pull origin main
dc exec -T php php bin/console doctrine:migrations:migrate -n
dc exec -T php php bin/console cache:clear
dc exec -T php php bin/console lint:container
dc exec -T php php bin/console messenger:setup-transports
dc exec -T php php bin/console app:inventory:bootstrap
dc up -d --no-deps workers_inventory inventory_outbox workers_events workers_users catalog_outbox nginx
```

Bootstrap reads existing SQL catalog projection, initializes missing inventory streams and closes archived products. Run offline; repair catalog projection first if necessary. New product events initialize inventory asynchronously. Wait for projection before GET. Existing API JWT required.

```bash
RES=$(cat /proc/sys/kernel/random/uuid)
curl -i -X POST "http://localhost/api/inventory/products/$ID/receive" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d '{"quantity":10}'
curl -i -X PUT "http://localhost/api/inventory/products/$ID/reservations/$RES" -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d '{"quantity":3}'
curl -s "http://localhost/api/inventory/products/$ID" -H "Authorization: Bearer $TOKEN" | jq
curl -i -X POST "http://localhost/api/inventory/products/$ID/reservations/$RES/confirm" -H "Authorization: Bearer $TOKEN"
dc exec -T php php vendor/bin/phpunit tests/App/Inventory
```

Expected stock after receive 10/reserve 3: on_hand=10,reserved=3,available=7; after confirmation: on_hand=7,reserved=0,available=7. Release instead would return available to 10.

Limitations: no Docker tests executed by author, no snapshot or projection rebuild for inventory, no reservation expiry, no reservation detail read endpoint, no separate versioned public integration events, no propagated correlation metadata for inventory yet. Queue declarations must precede catalog publication. Shared broker and database, MySQL tmpfs not durable across container stop. Lifecycle consumer relies on deterministic aggregate and optimistic concurrency rather than dedicated lifecycle inbox. Eventual consistency permits a temporary gap between catalog archive and stock close.
