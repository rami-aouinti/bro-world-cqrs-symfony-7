# Campaign Manager

Admin: Enterprise > Campaigns. Create a draft, edit it with version checking, then activate it. Dates are UTC; start inclusive, end exclusive. Active campaigns are filtered by dates and ordered by priority (higher first). Duplicate creates a new draft with dates reset. Uploads use the catalog banner media endpoint. Localized text and mobile images appear on the homepage. Product, category and brand targets are stored as metadata only; target URL determines the actual landing page. No checkout discount is claimed by this feature yet. Existing order coupons remain authoritative. Do not promise automatic discounts until pricing integration is implemented and tested.

Run marketing PHPUnit and frontend build before deployment.

## Automatic checkout pricing

Opt in per campaign with automatic_discount, currency and minimum_cents. Product/category/brand targets are ORed. With ORDER_CAMPAIGN_PRICING_ENABLED=1 in the order-service container, the checkout retrieves active pricing rules and chooses one by priority, saving, then ID. Explicit coupons take precedence; catalog-discounted items are excluded. The immutable order_campaign_claims row is persisted in the order transaction. Existing order totals and invoice allocation remain authoritative. Apply order migrations before deploying the new order service. If the pricing service fails while enabled, checkout fails rather than charging an unexpected amount. No usage caps or fixed discounts yet.

## Redemption management

Fixed amount campaigns, optional maximum discount, global budget and use limits are supported. Zero means unlimited. Campaign targets are ORed, a fixed discount cannot exceed the eligible subtotal, and the order retains at least one minor unit. All campaign candidates are locked in UUID order and checked within the order creation transaction. An exhausted candidate is skipped in favor of the next eligible one. Pending and paid orders consume quota; cancellation releases quota while retaining the original pricing snapshot. Budgets are in the configured campaign currency; editing currency after use should be avoided. Limits are lifetime per campaign ID, not per version. Apply both order migrations before deployment. No live cart quote or automated budget reset yet.

## Live checkout quote

Authenticated POST /api/orders/quote accepts only item IDs, quantities and an optional coupon. The same catalog and campaign candidate calculation is used by quote and create; preview does not reserve stock, write claims or lock campaign quotas. Results are advisory and revalidated on creation. Guest carts retain local estimates until authentication. The frontend debounces requests and ignores stale responses. No quote persistence or price guarantee is provided.

## Campaign order analytics

Admin Enterprise > Campaigns > Analytics. GET /api/orders/admin/campaigns/{id}/analytics is administrator-only and reads authoritative order claims in the Order Service. Lifetime metrics grouped by currency: paid orders, gross paid order revenue before refunds, paid discounts, reserved discounts, committed budget and uses, cancelled orders. Attribution covers automatically applied campaigns only; impression/click tracking and net revenue after refunds are not implemented. No new migration beyond redemption management. No customer identifiers are exposed.
