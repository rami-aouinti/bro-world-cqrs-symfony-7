# Campaign Manager

Admin: Enterprise > Campaigns. Create a draft, edit it with version checking, then activate it. Dates are UTC; start inclusive, end exclusive. Active campaigns are filtered by dates and ordered by priority (higher first). Duplicate creates a new draft with dates reset. Uploads use the catalog banner media endpoint. Localized text and mobile images appear on the homepage. Product, category and brand targets are stored as metadata only; target URL determines the actual landing page. No checkout discount is claimed by this feature yet. Existing order coupons remain authoritative. Do not promise automatic discounts until pricing integration is implemented and tested.

Run marketing PHPUnit and frontend build before deployment.

## Automatic checkout pricing

Opt in per campaign with automatic_discount, currency and minimum_cents. Product/category/brand targets are ORed. With ORDER_CAMPAIGN_PRICING_ENABLED=1 in the order-service container, the checkout retrieves active pricing rules and chooses one by priority, saving, then ID. Explicit coupons take precedence; catalog-discounted items are excluded. The immutable order_campaign_claims row is persisted in the order transaction. Existing order totals and invoice allocation remain authoritative. Apply order migrations before deploying the new order service. If the pricing service fails while enabled, checkout fails rather than charging an unexpected amount. No usage caps or fixed discounts yet.
