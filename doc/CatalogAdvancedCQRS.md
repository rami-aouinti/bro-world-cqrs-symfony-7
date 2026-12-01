# Advanced CQRS

MySQL remains the primary product projection. Elasticsearch catalog_products_v1 is a second projection built from the committed SQL read model by ElasticProductConsumer, after Inbox priority 20 (search priority 15). External version = playhead+1 prevents stale updates. Redis caches product detail by UUID and SQL projection version, TTL 60s; cache failure falls back to SQL. It still performs one SQL version lookup to avoid serving an old projection after an update. This is not a write-side consistency guarantee. Existing GET /products stays unchanged. New GET /products/page and /products/search return items,total,page,limit. Filters: page,limit,status,currency,minCents,maxCents,sort=name|price_asc|price_desc. Price comparisons require currency. Search adds q, relevance sorting by default. Window capped at 10000.

## Install (do not stop MySQL)
```bash
alias dc='docker compose -f docker-compose.yml -f etc/dev/docker-compose.yml'
dc stop nginx workers_events workers_users catalog_outbox
git pull origin main
dc build php workers_events workers_users catalog_outbox
dc up -d --no-deps redis php
dc exec -T php php bin/console doctrine:migrations:migrate -n
dc exec -T php php bin/console cache:clear
dc exec -T php php bin/console lint:container
dc exec -T php php bin/console app:catalog:search:reindex --offline
dc up -d --no-deps workers_events workers_users catalog_outbox nginx
```

The PHP image adds php83-pecl-redis. If unavailable, the build must be adjusted; cache fallback does not require Redis at runtime. The offline reindex deletes only catalog_products_v1, not the event index. It reads SQL, so rebuild SQL first if necessary. No online alias swap. Stop all writes and consumers during reindex; search may be incomplete on failure, rerun.

```bash
curl -s 'http://localhost/api/catalog/products/page?page=1&limit=10&status=published' -H "Authorization: Bearer $TOKEN" | jq
curl -s 'http://localhost/api/catalog/products/search?q=MacBook&currency=EUR&minCents=10000' -H "Authorization: Bearer $TOKEN" | jq
dc exec redis redis-cli INFO stats
dc exec -T php php vendor/bin/phpunit tests/App/Catalog/Application/Query
```

BusTimingMiddleware logs class, elapsed milliseconds and success, not command payload. Query validation occurs in immutable query constructors, not a generic validation middleware. Transactions remain in ProductStore and Inbox; no blanket transaction middleware is installed. Search retries use existing Messenger failed transport; SQL may be updated before search. No HTTP command idempotency, async command bus, cursor pagination or read-your-writes token yet. Tests not run in Docker. MySQL tmpfs remains a durability limitation.
