# Checkout coupon pricing

Order remains the authority for coupon claims. Discounts use integer minor currency units, round percentage discounts down, exclude already discounted or ineligible products and retain at least one minor unit on the eligible subtotal. The calculation is isolated in CouponDiscount and covered by unit tests. Existing database locks, claim limits, and cancellation compensation remain unchanged.

Marketing campaign names are informational; campaign-to-coupon synchronization is not implemented by this change. Do not treat an active campaign as a valid coupon.

Verify from the order service directory with `vendor/bin/phpunit tests/Unit/CouponDiscountTest.php`. Verify Marketing security configuration with `php bin/console lint:yaml config/packages/security.yaml` in the marketing service.
