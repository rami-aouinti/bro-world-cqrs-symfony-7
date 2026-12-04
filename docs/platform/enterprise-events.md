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
