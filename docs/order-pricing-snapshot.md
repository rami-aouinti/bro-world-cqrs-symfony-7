# Order pricing breakdown

Checkout snapshots store the catalog unit price, regular unit price, charged unit price, promotion identifier/name/deadline and separate catalog and tier line savings. Quantity pricing uses the lower of the current catalog price and applicable tiers (not additive stacking). Existing order-level coupon and campaign rules are unchanged.

Quote and customer order detail expose price_breakdown calculated from stored line values and final gross. Gift cards are tender, not discounts. Historical orders with no stored split report null for catalog/tier savings rather than guessing. Invoice snapshots continue using the charged line totals and final gross; no invoice contract changes, and no existing invoices are rewritten.

No migration required: shop_orders.items is JSON. Tests added, not executed. PDF display of separate savings, refund allocation by discounted line, and quote-to-confirm price-change acknowledgement remain outstanding.

## Invoice and refund follow-up
New discounted automatic invoice snapshots carry optional regular_gross_minor; the shared contract derives discount_gross_minor and the renderer displays both amounts including VAT. The actual net/tax/gross totals are unchanged. Existing snapshots without the optional field retain their original canonical representation and fingerprint. Deploy order and billing together because the contract is shared.

Returns already allocates the captured amount proportionally across immutable charged order lines and distributes remainder cents across partial refunds. A regression test covers catalog-discounted units plus an order-level reduction. This preserves current proportional allocation policy; it does not implement campaign-target-specific allocation, nor change gift/mixed tender eligibility. Existing PDFs are not regenerated. Tests have not been executed.
