# Order performance — compact deployment

## Scope

Order SQL existence checks, retry writes, optional benefits reads, campaign segmentation and unlimited claims, coupon preview aggregate, read-only diagnostics. Catalog checkout pricing returns up to ten published products using six business SQL reads, including batch bundle definitions. No migration. No payment feature is enabled by this rollout.

## Validation before activation

Run the Catalog and Order PHPUnit suites in development/CI environments with development dependencies. The unit tests mock DBAL and transport; they do not prove MySQL locking or RabbitMQ durability. Check the actual unique order_id indexes on coupon claims, campaign claims and gift card reservations using app:order:diagnostics --indexes before validating the joined read path. Compare order detail JSON and price breakdowns for ordinary orders, coupons, campaigns and gift cards.

Batch pricing is disabled by default (ORDER_BATCH_PRICING_ENABLED=0). Compare the new endpoint against individual product detail responses for published products, promotions, tiers, brands, categories, available/unavailable bundles and mixed currencies. Exercise missing and duplicate product IDs. Test authenticated order quotes and checkout in an isolated environment before enabling it in production. Do not generate real payments to benchmark.

## Rollout

From repository root using the compact dcpall alias:

```bash
git pull --ff-only origin main
python3 scripts/platform-compact.py prepare
dcpall config --quiet
export COMPOSE_PARALLEL_LIMIT=2
dcpall build catalog-service order-service
dcpall run --rm --no-deps --entrypoint php catalog-service bin/console lint:container
dcpall run --rm --no-deps --entrypoint php order-service bin/console lint:container
dcpall run --rm --no-deps --entrypoint php order-service bin/console app:order:diagnostics --indexes
dcpall up -d --no-deps --no-build --force-recreate --wait --wait-timeout 180 catalog-service
dcpall up -d --no-deps --no-build --force-recreate --wait --wait-timeout 180 order-service
dcpall up -d --no-deps --no-build --force-recreate order-payment-consumer order-shipment-consumer order-worker order-outbox order-integration-outbox
dcpall ps order-service order-payment-consumer order-shipment-consumer order-worker order-outbox order-integration-outbox
dcpall exec -T order-service php bin/console app:order:diagnostics
```

Recreate only running workers that use updated images as needed, preserving compact markers. Check gift-card-reconciliation separately if running. Do not remove orphan containers or old database volumes. Do not run checkout activation until parity and integration tests pass.

To enable batch pricing after validation, set ORDER_BATCH_PRICING_ENABLED=1 in .env.production, regenerate compact configuration and recreate order-service only. Rollback the flag to 0 and recreate order-service. No automatic fallback occurs for failed batch calls.

## Remaining reliability work

Outboxes retain existing publication order and transaction boundaries. A poison event can block subsequent publication; diagnose and repair rather than dropping it. Broker confirmation, real redelivery and concurrent coupon claims require integration tests. No exactly-once delivery guarantee is claimed.

Measure actual HTTP latency and database workload; the six reads and reduction of up to ten HTTP calls to one describe code paths, not measured production throughput.
