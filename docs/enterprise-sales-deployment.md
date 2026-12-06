# Enterprise Sales deployment checklist

Do not deploy until the PHP and frontend tests pass in a development environment. The production images may omit PHPUnit and Node dev dependencies. Never run destructive fixture suites against production databases.

1. Back up catalog, order, billing, reporting and returns databases; record currently deployed image tags and commit.
2. git pull --ff-only origin main
3. Use docker compose --env-file .env.microservices --env-file .env.production -f compose.microservices.yaml -f compose.production.yaml --profile '*'.
4. Validate config, then build catalog-service order-service billing-service reporting-service returns-service shop admin.
5. Run catalog migrations and messenger:setup-transports before starting pricing workers. Existing production metrics also require these migrations.
6. Recreate affected API and worker containers using the new shared contract images. Check service names with config --services before using them.
7. Start catalog-pricing-worker catalog-pricing-outbox catalog-pricing-observer; verify queue catalog_pricing, outbox pending/oldest age and public sale listing.
8. Test a future promotion, activation, overlapping rules, expiry, coupon interaction, quote price mismatch, a paid demo order, invoice, refund in a non-production environment, and reporting export.

Metrics on existing /api/internal/catalog/metrics: catalog_pricing_outbox_pending, catalog_pricing_outbox_oldest_seconds and catalog_promotions by status. Alert rules should use oldest pending > 120s for 5 minutes, and missing scrape monitoring. No alert rules are installed by this change.

Known limitations: observation polls every minute after completing a scan; exact lifecycle events and effective-price Elasticsearch projection are not implemented. Price reference is regular catalog price, not a verified statutory 30-day lowest price. Before public commercial use, implement applicable price-indication compliance. Legacy reporting backfill is not performed. Quote comparison is optional for legacy API clients. Refund allocation remains proportional. All changes need runtime verification; do not mark production ready on the basis of commits alone.
