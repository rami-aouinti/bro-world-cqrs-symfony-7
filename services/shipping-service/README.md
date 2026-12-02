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
The admin reads shipments from Shipping and uses
`POST /api/shipments/admin/{orderId}/transition` for existing shipments.
Send `{"status":"shipped","carrier":"DHL","tracking_number":"QA123"}` or
`{"status":"delivered"}`. Shipping applies the same transition rules as
carrier webhooks and commits the audit event and integration outbox with
the shipment update. Repeating the same transition and details is safe.

The shop gets tracking from the owner-only Order API after the Shipping
event reaches the Order projection. An Order shipment already present
before the split remains editable through its compatibility path when
Shipping has no matching record. Historical rows still need a separate
backfill. If neither service has a shipment, the admin waits for the
OrderPaid consumer to create it.

## Historical shipment backfill

With the updated Order and Shipping containers running, run from the repo root:

```bash
./scripts/platform-shipping-backfill.sh --dry-run
./scripts/platform-shipping-backfill.sh --apply
```

The dry run validates legacy paid shipments and reports eligible, existing,
invalid and conflicting records. Review any conflicts before applying. A
conflict means Shipping has an earlier state or incompatible tracking details.
The import leaves that record for manual reconciliation. Pause legacy admin
edits during the import and rerun the dry run afterward.

The pipe transfers address data directly between containers and writes only
counts and problem identifiers to the terminal. Each new shipment preserves
state, address and timestamps, gets an audit snapshot, and re-arms any
deferred webhooks. Existing shipments stay as they are. Repeated imports
are safe, including after a partial run. Order retains its original shipment
history. No duplicate `order.paid` event is emitted.
