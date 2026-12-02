# Bro World Shipping Service

Independent owner of shipment lifecycle, carrier tracking providers, signed carrier webhooks, shipment event inbox/outbox and audit history.

## Runtime
- HTTP API: port 8080 inside the platform network.
- Webhooks: `POST /api/webhooks/shipping/{dhl|dpd|ups|gls|hermes}`.
- Admin operations: `PUT/GET /api/shipments/admin/{orderId}` (ROLE_PLATFORM_ADMIN).
- Webhook secret: `SHIPMENT_WEBHOOK_SECRET`; the endpoint fails closed when unset.
- Async transport: RabbitMQ exchange `shipping_events`, queue `shipping_shipment_events`.
- Worker: `messenger:consume shipment_events --bus=messenger.bus.event.async`.
- Outbox relay: `app:shipping:outbox`.

## Webhook contract
HMAC-SHA256 of the exact raw request body in `X-Shipping-Signature` (optionally prefixed by `sha256=`). Payload includes `event_id`, `order_id` (UUID), `event_type` (`shipment.preparing|shipment.shipped|shipment.delivered`), `occurred_at` (RFC3339), and optional `tracking_number`. Carrier is derived from the route, never trusted from the body.

The inbox persists an event and outbox row atomically. Duplicate provider event IDs are idempotent; reusing an ID with a different payload returns 409. The outbox relay publishes durable Messenger messages. Processing is asynchronous and transition-aware; premature events are deferred until their preceding transition exists.

## Migration status
This service is introduced as a strangler migration. The existing order-service shipment endpoints and tables remain a compatibility path until the admin frontend and order-paid event integration are switched over. Do not remove the legacy schema before data backfill and cutover.
