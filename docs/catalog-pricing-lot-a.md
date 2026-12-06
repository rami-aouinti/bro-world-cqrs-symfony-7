# Catalog pricing — Lot A

Product promotions use catalog_promotions and ManagePricing. UTC start is inclusive, end exclusive. Currency must match. The lowest price wins; ties use lexical promotion ID. No stacking within catalog promotions. Prices are integer minor units.

Admin endpoints (ROLE_PLATFORM_ADMIN):
- GET /api/catalog/pricing/{id}/history: authoritative base-price events.
- GET /api/catalog/pricing/{id}/audit?page=1&limit=50: rule edits and effective prices immediately before and after each edit.
- GET /api/catalog/pricing/{id}/quote: current effective unit price (not a checkout guarantee).
- Existing GET/POST/PUT promotion endpoints remain available.

Migration Version20261206010000 creates catalog_promotion_audit. Promotion mutation and audit are atomic; product row lock serializes promotion writers. Actor identifiers are hashed. Existing rules are not retroactively audited.

Order Checkout already reads catalog effective price and excludes discounted lines from automatic marketing campaigns. Marketing campaign selection remains cart-level and is not included in catalog quotes. Coupons, quantity tiers, eligibility and campaign budgets must be evaluated at checkout.

Audit records are not a continuous advertised-price history: scheduled boundaries and base-price changes are not captured as effective-price transitions. No 30-day lowest-price compliance claim is made. Full effective-price timeline, cross-service contract tests and production validation remain outstanding.

Before deployment run migration, catalog PHPUnit and Symfony container lint. No rebuild or migration was run by this change.

## Observed effective-price history
Migration Version20261206011000 adds change-only observations. Run app:catalog:pricing:observe periodically (e.g. every minute using a single scheduler); the command traverses published products with bounded keyset pages and locks each product while observing. GET /api/catalog/pricing/{id}/effective-history exposes cursor-paginated observations. First execution creates a baseline, repeated identical observations are deduplicated. A promotion that starts and expires between scans can be missed; observed_at is the observation time, not an asserted exact transition time. This does not constitute a complete advertised-price history or legal reference price. No scheduler is installed by this commit; configure at deployment. Run integration and migration tests before enabling the scheduler.
