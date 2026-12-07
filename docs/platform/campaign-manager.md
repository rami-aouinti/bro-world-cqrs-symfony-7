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

## Campaign traffic metrics

Anonymous daily counters in Marketing Service. POST /api/marketing/public/campaigns/{id}/events accepts only impression or click. Impression means at least half the card intersects the viewport for one second with visible document, once per mounted card. No cookie, visitor ID or persistent browser identifier is used; GPC/DNT signals suppress collection. The admin-only metrics endpoint supports 7/30/90 UTC days. Counts are approximate, repeat visits and bots may inflate them; no individual conversion attribution. Public endpoint abuse protection and retention policy still require production review. Apply marketing migration and reload Kong routing before deployment.

## Calendar and customer segments

Campaign calendar uses the existing calendar design and a month-scoped administrator API. Scheduled campaigns span every intersecting UTC day; end is exclusive. Overlap is informational, not an actual promotion conflict. Unscheduled campaigns remain in the campaign table. The customer segment is all, new (no paid order), or returning (at least one paid order), computed from the authenticated owner's order history in Order Service, never a browser assertion. Segment affects automatic discounts only, not public banners. A concurrent payment may change eligibility between quote and order; this is evaluated from current paid history at pricing time, not a first-order reservation. Use per-customer limit for one-use campaigns. No new migration.

## Newsletter consent foundation

Newsletter consent records and append-only consent evidence are stored in Marketing Service. Requests require explicit consent, consent text version, locale and a valid email. Requests are idempotent and only create pending records; they do not authorize mail delivery. Admin newsletter summary exposes counts, not addresses. Public signup and unsubscribe UX are not activated until confirmation delivery and signed token workflows exist. The footer displays an informational placeholder only. Apply marketing migration. Before enabling public registration, implement rate limiting, data retention and confirmation outbox, signed unsubscribe links, and recipient consent checks before delivery. No messages are sent in this lot.

## Double opt-in

Confirmation requests write an outbox entry in the same transaction. HMAC purpose-bound tokens use a random nonce; confirmation expires after 24 hours, unsubscribe remains valid for the subscription generation and is revoked by resubscription. The relay uses the existing Notification Service idempotent PUT endpoint and machine token; it is an HTTP outbox relay, not a new RabbitMQ transport. Enable only after migration, SMTP and machine-role verification, public endpoint abuse protection and consent text review. Configure MARKETING_NEWSLETTER_SIGNUP_ENABLED=1, MARKETING_NEWSLETTER_TOKEN_SECRET (32+ random characters) and MARKETING_NEWSLETTER_ORIGIN (HTTPS Store origin). Default disabled. Email links contain fragment tokens, and confirmation requires a deliberate POST to prevent automated link scanners from confirming. No promotional sending yet.

## Subscriber management and email preparation

Admin newsletter workspace offers paginated subscriber records with status filters, plain-text templates with optimistic versions, responsive previews, and draft send plans containing immutable template snapshots. Plan cancellation is available. The list is administrator-only and does not expose token nonces. Plans do not enqueue messages. HTML transport, test delivery, bulk delivery, consent rechecks at send time, abuse protections, and automated abandoned cart recovery remain disabled/unimplemented. Apply marketing migration before deployment.

## Audience preparation (no sending)

Administrators can approve future drafts. At the scheduled UTC time, run `php bin/console app:newsletter:prepare <plan-uuid>` repeatedly until the plan becomes prepared. Each transaction selects at most 100 confirmed subscribers matching the template locale, confirmed by the scheduled time. Unique plan/subscriber keys and row locking prevent duplicate preparation. Cancellation also cancels prepared rows. GET `/api/marketing/admin/newsletter/plans/{id}/deliveries` returns aggregate statuses without exposing email addresses or consent tokens. No SMTP or Notification Service calls occur. The nonce must be rechecked at handoff and actual delivery; retry and final transport are not implemented. Apply migration first.

## Promotional delivery (opt-in)

Run `php bin/console app:newsletter:deliver` periodically from Marketing. It prepares due plans, hands off at most 20 jobs per invocation using their stable UUID, adds localized unsubscribe links and polls notification status. Both MARKETING_NEWSLETTER_DELIVERY_ENABLED and NOTIFICATION_NEWSLETTER_DELIVERY_ENABLED must be 1 in the respective service/worker containers; default off. Both require PLATFORM_CLI_SECRET and the existing machine admin role. Marketing also requires the newsletter token secret and HTTPS origin. Notification checks current consent and plan status immediately before SMTP; failures are fail-closed. A revoked recipient is marked failed in the existing notification schema. SMTP acceptance is not inbox delivery; SMTP cannot guarantee exactly-once. A cancellation concurrent with SMTP cannot retract an in-flight message. Handoff failures retry five times then remain handoff_unknown for operator reconciliation; status polling retries with capped backoff. Do not enable until integration tests, SMTP sandbox, environment wiring and public endpoint abuse protection are verified. No automatic scheduler is installed by this change.

## Scheduler and delivery dashboard

The marketing profile includes `marketing-newsletter-delivery`, a 30-second bounded polling loop using the existing Marketing image. Both feature flags are wired into Compose and default to zero. Notification worker shares its service environment, including the machine secret. Rebuild both images, apply prior migrations, and recreate both workers before sandbox testing. Admin newsletter plan rows now open aggregate delivery statistics; sent means SMTP accepted. Unknown handoffs are polled by UUID without repeating the PUT; a persistent 404 requires operator investigation. HTML templates and test emails are not implemented in this change.

## Structured HTML designer (preview)

Templates support up to 20 ordered heading, text, image, button and divider blocks. Server validates HTTPS links, escapes user text, renders a table-based responsive email, and snapshots blocks in new plans. Admin preview uses a sandboxed iframe; remote images may still load in the browser. Apply marketing migration before deploying. Plain-text body remains mandatory and is the only content actually delivered until MIME integration is implemented. No test emails are sent by this change. Existing templates remain compatible.

## Scheduling and test delivery
Browser date inputs are local time, converted to UTC ISO timestamps; plan rows display local time and an approved-plan countdown. Send now atomically approves and makes an untouched plan due for the existing polling worker (not synchronous SMTP). Reschedule returns an untouched plan to draft for explicit approval; plans with any audience rows cannot be changed. Delivery statistics have a Refresh action. Test email uses the saved plain-text template and a stable notification UUID, without creating subscribers or campaign statistics. Set MARKETING_NEWSLETTER_TEST_RECIPIENT to a single operator-controlled mailbox (Mailpit recommended); empty disables testing. Tests are administrator-only and labelled TEST; HTML transport is unchanged. Existing platform-cli machine role is required. Rebuild Marketing and admin, recreate Marketing workers; no schema migration for this change.

## HTML SMTP and sortable designer
Structured blocks are rendered server-side into HTML for new campaign handoffs and test mail. SMTP emits multipart/alternative (plain text first, HTML second); unsubscribe links remain in both campaign formats. Existing attempts retain plain text unless an HTML handoff marker exists, preserving idempotency. Apply the marketing migration before starting updated workers. Deploy Notification first, then Marketing and admin. HTML test mail remains limited to the configured mailbox; no tracking or remote image fetching by the server. Drag handles support pointer and keyboard sorting; existing up/down controls remain. Dedicated machine roles are not changed in this lot.

## Dedicated newsletter machine identities
Set independent 64-hex secrets MARKETING_NEWSLETTER_CLIENT_SECRET and NOTIFICATION_NEWSLETTER_CLIENT_SECRET and run scripts/platform-newsletter-auth.sh. Empty values retain legacy platform-cli compatibility. Before switching Marketing identity, disable new signup and plans and drain confirmation outbox and all active deliveries including handoff_unknown: notification ownership is bound to the machine subject. Rebuild Marketing and Notification with shared-core, recreate workers. Do not remove platform.admin from platform-cli without auditing other integrations. New clients have only newsletter.notify (individual notification UUID GET/PUT, actor isolated) or newsletter.consent.check (exact POST consent endpoint). Validate with Mailpit. No live realm mutation on deploy.

## Welcome automation
Opt-in MARKETING_AUTOMATION_ENABLED=1. Admin selects a saved template and delay (1–10080 minutes), then explicitly enables the rule. Only newly confirmed subscribers of matching locale after activation are eligible. One run per rule/subscriber, transactional targeted plan, consent rechecked by normal delivery worker. Disabling cancels active plans; in-flight SMTP cannot be recalled. No historical replay, abandoned-cart linkage, A/B or revenue attribution yet. Apply migration first.

## Newsletter audience segments
Manual plans snapshot all/recent/established audience selection; recent means confirmed within 30 days of scheduled UTC, established means earlier. Existing plans default to all. Language and current consent remain mandatory. Automation plans stay targeted to their original subscription generation. No customer purchase or cart inference is made from email addresses.

## Customer cart persistence foundation
Cart Service exposes authenticated GET/PUT /api/cart/me, scoped to SHA256 issuer + subject (same owner scheme as Order). It stores only canonical product UUIDs and quantities, with optimistic version checks and no client prices or email. Shop mirrors subsequent cart changes after authenticated initialization; pre-login cart import, cross-device restoration, conflict recovery and server-side conversion reconciliation are not yet implemented. Admin GET /api/cart/admin/inactive-snapshots?minutes=60 shows anonymous inactivity candidates, not verified abandoned carts. No email is sent from these candidates. A future recovery workflow requires explicit purpose-specific consent, trusted identity mapping, server-side order reconciliation and final checks. Apply cart migration and rebuild cart-service/shop.

## Authenticated cart restoration
Server snapshots are restored on sign-in and explicit reload, with catalog metadata fetched from the public product API. Anonymous localStorage remains separate; no implicit import or merge. Cart edits are blocked while loading or after an error/conflict, and the Cart page offers explicit reload of server state (discarding unsynchronized local changes). Versioned writes are serialized; account changes invalidate pending callbacks. This does not yet reconcile orders on the server or trigger recovery email. Test two devices, empty cart, sign-out, unavailable product, and conflict before rollout.

## Paid-order reconciliation and purchase history
New paid orders publish order.customer_purchase_recorded.v1 from the transactional order outbox. The dedicated Cart consumer records one purchase per order ID and only subtracts purchased quantities if the snapshot was last changed strictly before order creation. Later cart changes are preserved; such cases require manual/client reconciliation. Purchase history starts at deployment (no historical backfill or refunds adjustment). Apply Cart migration and initialize the consumer transport before deploying the new Order publisher. Do not remove the existing order queues. New event excludes email and shipping data. 

## Commercial segment explorer
Marketing admin opens Customer segments (Cart read model). GET /api/cart/admin/customer-segments is administrator-only. Filters: all buyers, first-time, returning, VIP (gross minor-unit threshold), inactive (days); all are scoped to one currency, paginated to 200 pages, and return no identity or email. Data covers newly projected paid orders only, not refunds, never buyers or historical backfill. This is read-only analytics, not yet a newsletter audience filter. No additional worker or migration beyond customer_purchases required.

## Abandoned cart recovery
Apply Cart migrations and deploy Notification worker before enabling. CART_RECOVERY_ENABLED=1 and NOTIFICATION_CART_RECOVERY_ENABLED=1 are separate opt-ins; CART_RECOVERY_DELAY_MINUTES defaults to 1440 (60–10080), SHOP_PUBLIC_ORIGIN must be HTTPS. Customer opts in or revokes on /cart; email is taken only from verified token. One reminder per snapshot version and at most one prepared reminder per customer per seven days. Notification checks consent generation, snapshot version, inactivity and observed paid orders immediately before SMTP. Uses platform-cli machine identity; do not rotate mid-handoff. Unknown handoffs require operator review; SMTP acceptance is not inbox delivery. Eventual purchase projection lag and in-flight SMTP cannot guarantee zero race; no attribution or historical purchase backfill. Test with Mailpit before activation. Admin Marketing > Cart recovery exposes counters without email addresses.

## Visual workflow drafts
Marketing > Workflow builder creates persistent, versioned draft graphs with one trigger, wait and email-template nodes. Graphs must be linear, connected and acyclic, with at least one action; server checks template existence. GET/PUT /api/marketing/admin/workflows is admin-only. This editor uses existing React components, not React Flow; no scheduler or execution, activation, branching, sending or event binding yet. Apply Marketing migration and rebuild admin/marketing. Existing independent automation workers are unchanged.

## Welcome workflow execution
MARKETING_WORKFLOW_EXECUTION_ENABLED defaults to 0; also requires MARKETING_NEWSLETTER_DELIVERY_ENABLED=1. Explicit activation snapshots the template and graph version; only newsletter_confirmed followed by zero or more waits (total <=7 days) and one final email is executable. Existing worker polls confirmed subscriptions after activation; one run per workflow/subscription across reactivations. Disabling cancels pending plans and final consent check rejects old versions. Global flag off prevents new runs and rejects workflow deliveries during final check; SMTP already in flight cannot be recalled. Editing enabled graphs is forbidden. Admin shows plan/delivery counts. No RabbitMQ event trigger, branching, cart or purchase execution yet. Avoid duplicate independent welcome automations; test with Mailpit. Apply Marketing migration before starting updated worker.

## Conditional language action
Welcome workflows may end in a locale_branch node instead of send_email. The YES template must have the selected locale; optional ELSE template must have another locale. Other languages receive no email. Both templates are snapshotted at activation; existing active linear snapshots are compatible. Branches remain terminal, not arbitrary graph subtrees; no purchase/segment predicates or new migrations. Existing consent and per-workflow/subscription idempotency remain. Disable before editing. Deploy Marketing and admin together and validate with Mailpit.

## React Flow canvas
The editor now includes a controlled React Flow canvas with draggable nodes, saved coordinates, zoom, minimap, edge deletion and reconnection. Graphs remain a single directed chain; language branching is a terminal node, not arbitrary graph subtrees. The form editor remains available. Adding, removing or reordering steps reconnects the sequence; explicit edge editing must produce one connected chain before save. Active workflows are read-only. Uses pinned @xyflow/react 12.8.2 and lockfile entries; run npm ci and frontend tests before rollout. No server migration or worker change.

## Newsletter A/B experiments
Manual plans may specify variant_b_template_id and variant_b_percent (integer 10–90, default 50). Both saved templates must use the same language and are snapshotted at plan creation. Existing automation plans and old deliveries default to A. Stable SHA-256 assignment by plan/subscription is persisted with the unique delivery row, preserving consent checks and handoff retry identity. Delivery dashboard reports per-variant status counts and SMTP acceptance rates, not opens, clicks, conversion or statistical winners. Apply marketing migration before running updated code; rebuild marketing-service and admin. No additional worker or feature flag; explicit experiment selection and existing approval/delivery flags apply.

## Aggregate Newsletter link measurement
MARKETING_CLICK_TRACKING_ENABLED=0 by default. Manual plan creation can explicitly opt into aggregate_clicks; existing and automated plans remain untracked. Only HTML button URLs on the configured HTTPS storefront origin with allowlisted catalog/product/category/brand paths, no query or fragment, are rewritten. Shared link IDs are campaign/variant/block/destination hashes, never subscriber IDs; public redirect uses stored validated destination. No cookies, IP, user agent, recipient-level events or invisible pixels are recorded by this feature (infrastructure access logs may exist). Counts are raw GET requests, including scanners, repeats and forwards, not unique clicks or reliable CTR; request/accepted email is descriptive only. Disabling flag stops counting but keeps existing redirects functional if origin unchanged. First handoff freezes tracking mode to maintain retries; avoid changing origin mid-handoff. Apply migration before updated worker. Review privacy notice and applicable requirements before enabling. No order attribution yet.


## Purchase journey inbox operations

The optional `marketing-journey-consumer` shares the Marketing image family and database. It consumes `journey_purchases` from its independent `marketing_journey_purchases` queue. The worker only validates and deduplicates purchase receipts; it cannot send email, resolve subscribers or reconstruct historical purchases. Purchase and cart journey activation remain unsupported.

Production uses the compact pull-only deployment. Apply the additive Marketing migrations with the candidate image before running the new consumer. Regenerate the compact Compose model (`python3 scripts/platform-compact.py prepare`) and verify that the deployment planner includes the new worker in the Marketing family. The existing deploy-microservices script updates active workers only: after successful migration and release, confirm the new worker has the same pinned registry image as marketing-service with `dcpall config --format json`, then explicitly start it with `dcpall up -d --no-deps --pull never marketing-journey-consumer`. Do not use blanket Compose up with all profiles to activate this optional worker. Do not start it against the old local image.

Diagnostics:

- `dcpall exec -T marketing-service php bin/console app:journey:inbox:status`
- `dcpall exec -T marketing-service php bin/console messenger:stats journey_purchases`
- `dcpall exec -T rabbitmq rabbitmqctl list_queues name consumers messages_ready messages_unacknowledged`
- `dcpall logs --tail=100 marketing-journey-consumer`

Queue provisioning begins when Messenger sets up the transport; earlier events are not automatically backfilled. Monitor pending and failed messages, restarts and memory use. A failed queue may contain original purchase event payloads; restrict operator access and avoid exporting them. Do not blindly retry conflicting or invalid events.

The inbox retains a minimal receipt and fingerprint for deduplication. No automatic deletion is configured: deleting receipts permits old orders to be accepted again. Define and approve the replay horizon, retention requirements and a coordinated deletion or tombstone strategy before enabling scheduled purging. These receipts are not anonymous data and must be included in the applicable data retention and access policy. This feature does not establish a verified customer-to-newsletter subscription association.
