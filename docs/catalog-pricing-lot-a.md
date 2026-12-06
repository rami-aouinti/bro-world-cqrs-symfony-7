# Catalog pricing — Lot A foundations

Existing product promotions use catalog_promotions and the ManagePricing service. Active promotions are selected by UTC start (inclusive) and end (exclusive), currency and product. The lowest effective price wins; ties use lexical promotion ID. No stacking occurs within catalog promotions. Prices are integer minor units. The public pricing enrichment now also exposes discount_cents where the enriched payload is returned.

Admin base-price history: GET /api/catalog/pricing/{id}/history with ROLE_PLATFORM_ADMIN. It reads ProductCreated and ProductPriceChanged directly from the Broadway event stream and does not require migration or backfill. This is base-price history, not a complete historical record of advertised or effective prices; do not use it as a 30-day lowest-price compliance claim.

Marketing campaigns remain governed by the existing order campaign engine. Cross-service price parity, effective-price auditing, checkout verification and storefront/admin changes are not delivered by this commit.

Run catalog PHPUnit and Symfony container lint before deployment.
