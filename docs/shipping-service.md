# Shipping bounded context

## Ownership

The shipping service is the source of truth for logistics:
- shipment lifecycle and tracking metadata;
- carrier tracking URL providers;
- signed carrier webhook intake;
- shipment event inbox, transition policy and audit stream;
- durable event publication through its outbox.

The order service remains the source of truth for commercial orders, payment state, totals, ownership and checkout. It emits the versioned `order.paid.v1` integration contract after the order status and its integration-outbox row are committed in the same database transaction.

## Event flow

1. Order Service commits `shop_orders.status=paid` and an `order_integration_outbox` row atomically.
2. `app:order:integration-outbox` publishes the shared `App\\Shared\\Contract\\Commerce\\OrderPaid` message to RabbitMQ exchange `order_events`.
3. Shipping Service consumes `order_events` and idempotently creates one `preparing` shipment per order.
4. Carrier webhooks are authenticated with HMAC-SHA256, persisted to `shipment_events`, and paired with `shipment_outbox` rows in one local transaction.
5. The shipping outbox relay dispatches `ShipmentEventReceived`; the worker applies valid transitions and retains deferred or ignored events for audit.
6. Every applied shipment transition is written to a second transactional outbox and published as `shipment.status_changed.v1`.
7. Order Service consumes those integration events, deduplicates them through its projection inbox, and updates its shipment read model and history. The admin order detail therefore remains compatible while Shipping owns the source data.

## Reliability

- Order-paid event IDs are deterministic UUIDv5 values, so retries do not create duplicate shipments.
- Shipment IDs are deterministic UUIDv5 values based on the order ID.
- Carrier event identity is unique by `(source, external_event_id)`; payload hash conflicts return HTTP 409.
- Webhook persistence and outbox insertion are atomic.
- RabbitMQ messages are persistent and carry stable message IDs.
- The worker uses row locks and idempotent event status handling.
- Events that arrive before shipment creation or before their preceding state are deferred and re-queued when the shipment becomes available.
- Shipping has its own failure transport.

## API

- `POST /api/webhooks/shipping/{dhl|dpd|ups|gls|hermes}`
- `PUT /api/shipments/admin/{orderId}` creates an administrative shipment in `preparing`.
- `GET /api/shipments/admin/{orderId}` returns the shipment, tracking URL and event stream.

The admin routes require `ROLE_PLATFORM_ADMIN`. Webhooks are public at the HTTP firewall but fail closed without `SHIPMENT_WEBHOOK_SECRET` and require a valid `X-Shipping-Signature`.

## Local platform

The commerce profile now includes:
- `mysql-shipping` and `shipping-service`;
- `shipping-migrate`;
- `shipping-worker` consuming both `order_events` and `shipment_events`;
- `shipping-outbox` for carrier event ingestion and `shipping-integration-outbox` for lifecycle publication;
- `order-integration-outbox` for the paid-order event publisher;
- `order-shipment-consumer` for the Shipping-to-Order projection.

Run `scripts/platform-commerce-up.sh` after the core platform is running. It creates missing shipping database credentials and the webhook secret in the local environment file.

## Transitional migration

The legacy shipment implementation, schema, webhook route and admin order detail projection remain in Order Service for backwards compatibility. New paid orders are also provisioned in Shipping Service through the integration event. Do not remove the legacy tables or routes until:
1. existing shipment rows and event history have been backfilled;
2. the admin frontend reads and mutates shipment data through Shipping Service;
3. Shipping Service emits shipment lifecycle integration events for Order projections and customer views;
4. reconciliation confirms parity and the cutover has been observed in production.

Carrier adapters currently provide tracking links only. Real carrier API polling and provider-specific webhook signature verification require official credentials and provider adapters.
