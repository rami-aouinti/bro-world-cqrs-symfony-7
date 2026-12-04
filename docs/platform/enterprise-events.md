# Enterprise integration events

New business writes atomically append an outbox row with a deterministic UUID derived from service, record and version. The relay publishes a versioned RecordChanged envelope using RabbitMQ publisher confirms and persistent delivery; failed publication is retried after 60 seconds. Delivery is at least once, not exactly once. Consumers must deduplicate by eventId and check aggregate versions. No customer data or actor identity is included.

The shared enterprise_events topic exchange binds enterprise_audit to enterprise.#. This queue is a temporary audit subscription; do not enable unbounded publication without a consumer or retention policy. No automated inventory, reward or fraud effects are implemented. Existing audit history is not replayed automatically.

Deploy migrations and rebuild each of the seven service images. Run bash scripts/platform-enterprise-outbox.sh --production manually. Schedule only after installing a consumer and verifying broker health. Do not start seven persistent workers on the small VPS.

## Audit inbox and controlled history recovery

Cart hosts the technical audit consumer in its own database (not a cross-service database connection). Its transactional inbox stores fingerprints; matching duplicates are ignored, conflicting identities go to the failure transport. Audit retains every version without triggering business actions, including historical backfill and out-of-order delivery.

Deploy the seven rebuilt images and apply the Cart and Recommendation migrations before using these commands. On a constrained host, use bounded scheduled consumers rather than seven permanent PHP workers. Use the same Compose production overlays as the API deployment.

Start the audit consumer with `php bin/console messenger:consume enterprise_events --bus=messenger.bus.event.async --time-limit=45 --memory-limit=128M` in cart-service. Run `messenger:setup-transports recommendation_paid_orders` in recommendation-service before new paid orders are published, then consume `recommendation_paid_orders` on the event bus with the same limits. Inspect `enterprise_audit_failed` and `recommendation_failed` explicitly. Do not start a competing consumer of the audit queue in any other service.

Run `bash scripts/platform-enterprise-backfill.sh --production` for a dry run. Add `--apply` to append up to 1000 missing historical audit events per service per run. Existing published/pending records are preserved; the command never invokes a business handler. Do not delete outbox history while relying on this recovery procedure. Start audit consumption before enabling recurring publication. Configure monitoring and a retention policy for the audit and inbox tables; no automatic deletion is provided.

## Paid-order recommendation projection

Recommendation subscribes to the existing order.reporting.paid.v1 contract with its own queue. One paid order contributes at most one count to each directional pair of distinct products, regardless of quantity. Inbox and pair updates share a database transaction. This is a historical co-purchase signal, not a personalized recommendation or refund-adjusted net-sales metric. No past orders are replayed automatically; no storefront endpoint is changed. Inspect the top 20 pairs using `app:recommendation:copurchases PRODUCT_UUID` in recommendation-service.

Other integrations (loyalty ledger, fraud authorization, inventory receipts, marketing consent, support workflows) still require domain contracts and business policies. The generic RecordChanged audit event must not trigger those effects.

## Optional persistent consumers and deployment

The `enterprise-events` Compose profile provides two dedicated consumers (audit and recommendation), not seven PHP outbox daemons. For small hosts, bounded manual runs remain an alternative. Keep the existing flock-protected publisher schedule; do not install duplicate crontab entries. The publisher needs access to the Docker socket, so it remains an operator-managed host task rather than mounting the socket in an application container.

On the public demo host, pause the existing outbox cron until deployment and consumer startup are verified. Back up the Cart and Recommendation databases, then run:

```bash
# dcpall must include both env files and both Compose files.
for service in cart marketing procurement loyalty support fraud recommendation; do
    dcpall build "$service-service" || break
done
# Only continue if all builds succeeded.
dcpall run --rm --no-deps cart-migrate
dcpall run --rm --no-deps recommendation-migrate
# Only continue if both migrations succeeded.
dcpall up -d --no-deps cart-service marketing-service procurement-service loyalty-service support-service fraud-service recommendation-service
dcpall exec -T cart-service php bin/console messenger:setup-transports enterprise_events enterprise_audit_failed
dcpall exec -T recommendation-service php bin/console messenger:setup-transports recommendation_paid_orders recommendation_failed
dcpall up -d --no-deps --force-recreate enterprise-audit-consumer recommendation-paid-order-consumer
dcpall logs --tail=50 enterprise-audit-consumer recommendation-paid-order-consumer
bash scripts/platform-enterprise-backfill.sh --production
```

Only after verifying the dry run and consumer health, run the backfill with `--apply`, publish pending events and resume the existing cron. Monitor queue backlog, failure queues and host memory. No production action is implicit in this documentation.

## Loyalty payment eligibility projection

Loyalty subscribes independently to capture, partial refund and refund events. The immutable movement and inbox fingerprint commit together; exact duplicates are ignored, conflicting event IDs fail. Refunds may arrive before capture; the diagnostic summary therefore shows signed net movements, separately per currency, and is not an authoritative customer points balance. The existing payment contract does not carry a customer identity. No points are granted or revoked until an authenticated order/customer association and explicit earning/reversal policy exist. Existing movements are not automatically replayed.

After building loyalty-service, apply loyalty-migrate, recreate the API and declare `loyalty_payment_movements loyalty_payment_failed` with messenger:setup-transports before enabling new traffic. Start `loyalty-payment-consumer` using the production Compose configuration. Inspect `app:loyalty:payment-summary ORDER_UUID`. This adds one optional PHP worker; monitor host memory. No real payment operation is initiated by this projection.

## Order ownership and demo points ledger

Order emits a separate order.loyalty.linked.v1 event in the paid-order transaction. It contains the existing pseudonymous owner hash, order UUID and currency; no shipping address or raw identity. Loyalty joins that event to its own payment movements under a per-order database lock, within the transactional inbox. Either arrival order works. Ledger entries record the delta from the prior entitlement, with no negative entitlement. The provisional demo policy is one point per full EUR of net captured funds; other currencies earn zero. No redemption, storefront balance or monetary conversion is provided. Review and approve the earning policy before real use. Restrict broker/database access to pseudonymous identifiers.

Deploy Loyalty migrations and its queue before upgrading Order and its outbox worker. Declare loyalty_order_links, loyalty_payment_movements and loyalty_payment_failed. Recreate loyalty-payment-consumer; it now consumes both streams. Historic paid orders are not linked automatically. Do not replay financial history without a separate reviewed recovery procedure. Integration and concurrency tests against MySQL/RabbitMQ are required before production deployment.

## Optional checkout fraud gate

The current actual checkout endpoint supports the fake payment provider; Stripe and PayPal are still separate sandbox flows. The feature flag ORDER_FRAUD_GATE_ENABLED=1 activates a synchronous Fraud decision before starting stock reservation in the existing fake checkout saga. The service uses the existing machine bearer token plus COMMERCE_INTERNAL_SECRET, a deterministic assessment UUID and immutable input fingerprint. Low-value EUR orders are auto-approved; high-value and non-EUR orders require manual review. This is a demo policy, not validated fraud detection. Operators use the existing Fraud admin assessment transitions to approve or reject a reviewed record. A manual review yields the existing retryable checkout 503 without starting reservation; retry the same order after review. Rejected orders use the existing compensation flow. Dependency errors fail closed. Orders already past the initial reservation boundary are not reevaluated to avoid interrupting an in-flight authorization.

Deploy and migrate Fraud first, recreate its API, rebuild Order and its outbox worker, then test on a demo host with the flag enabled. The flag defaults to off to avoid disrupting existing checkout. Do not enable in production until machine authentication, API routing, concurrency, manual review, retry and compensation have been tested. The existing generic enterprise audit records the assessment transitions. No real payment provider is integrated by this change.

## Procurement goods receipts

PUT /api/procurement/admin/purchase-orders/{id}/receipts/{receipt} accepts {"lines":[{"product_id":"UUID","quantity":3}]}. Use a stable receipt UUID for retries. Partial receipts leave the order ordered; full receipts close it. Over-receipt, duplicate products and cancellation after receiving are rejected. The status-only received transition now requires recorded quantities. Historic received orders are not replayed. Procurement stores receipt, lines and a dedicated outbox atomically. Inventory consumes procurement.goods_received.v1 and applies existing StockCommand receive through its transactional inbox, event store and inventory outbox. Projection visibility is asynchronous. A received purchase order means receipt recorded, not necessarily that Inventory has already consumed it. Monitor failures before reconciling; do not re-enter receipts with new UUIDs.

Deploy Inventory migration and declare inventory_procurement_receipts before Procurement migration/API upgrade. Rebuild and recreate inventory-worker and inventory-service; the existing worker consumes the additional transport. The host publisher script also publishes receipt events; suspend it until both services are upgraded. Test partial, full, duplicate and concurrent receipt handling against MySQL/RabbitMQ before production. Automatic replenishment suggestions, supplier selection and reconciliation UI remain separate work.

## Reorder suggestions and return support cases

Inventory's existing ordered projection transaction records availability snapshots in a dedicated outbox. Procurement consumes versioned snapshots and keeps only the newest version per product. Configure a threshold and target through PUT /api/procurement/admin/reorder-policies/{id} with {"threshold":10,"target":100}. GET /api/procurement/admin/reorder-suggestions returns current low-stock candidates; it never creates purchase orders. Suggestions do not account for outstanding supplier orders and need operator review. Existing stock is not automatically replayed; a future stock change emits a snapshot.

Returns writes a minimal ReturnRequested event to its own outbox on new requests. Support consumes it into a distinct return-case read model with one case per return, without raw customer IDs, reasons or refund actions. GET /api/support/admin/return-cases lists cases. This is not yet a full support ticket lifecycle or admin frontend.

Apply migrations for Inventory, Procurement, Returns and Support; declare consumer queues procurement_stock_signals and support_return_requests before starting the producers. Rebuild existing inventory worker and APIs. Start the optional procurement-stock-consumer and support-return-consumer, or use bounded manual consumers on a small VPS. The existing host outbox script publishes both new streams. Suspend it during rollout. Validate broker and DB integration before production; no historical replay occurs automatically.

## Storefront read integration

GET /api/loyalty/me/points derives the owner hash from the verified token, never a request parameter. It returns a balance and paginated ledger; responses are private and non-cacheable. The Shop account adds a Loyalty tab. Public GET /api/recommendation/public/products/{id} returns up to eight related product IDs with at least two historical co-purchases, without exposing counts or customer IDs. Shop resolves those IDs via the public Catalog API and falls back to existing category suggestions if unavailable. GET /api/marketing/public/campaigns exposes only names of active campaigns; the Cart displays informational campaign names. No campaign discount is introduced: Catalog and Order retain price/coupon authority. No abandoned-cart messaging, consent workflow or campaign-to-coupon synchronization is provided. All four locales have new strings. Deploy APIs and migrations first, then rebuild Shop using production overlays. Verify authorization, i18n and frontend build on CI before rollout.
