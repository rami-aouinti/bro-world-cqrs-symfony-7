> **Architecture note (migration in progress):** New shipping ownership is being established in the independent [Shipping Service](shipping-service.md). Its canonical webhook endpoint is also `POST /api/webhooks/shipping/{provider}`, backed by the `shipping_db`, `shipping_events` transport, and `shipping-outbox` relay. The Order Service endpoint documented below remains available as a compatibility path while the admin frontend and historical data are migrated. For new integration work, target Shipping Service.

# Shipment webhooks

The order service exposes a signed, provider-neutral ingestion endpoint:

`POST /api/webhooks/shipping/{provider}`

Supported provider identifiers are `dhl`, `dpd`, `ups`, `gls`, and `hermes`. This is an internal integration contract, not a claim that the service is already connected to those carriers' production APIs. Each carrier adapter must translate its official webhook format and signature scheme into this contract.

## Configuration

Set `SHIPMENT_WEBHOOK_SECRET` to a high-entropy secret shared with the trusted webhook adapter. The compose commerce profile passes this value to the order service. If it is unset, the endpoint fails closed with HTTP 503.

Sign the exact raw HTTP request body using HMAC-SHA256 and send the lowercase hexadecimal digest in `X-Shipping-Signature`. The optional `sha256=` prefix is accepted. Comparison is constant-time.

## Request body

```json
{
  "event_id": "carrier-unique-event-id",
  "order_id": "8b3c5b7a-7b11-4e8d-9f35-1d3c7c4c0a10",
  "event_type": "shipment.shipped",
  "occurred_at": "2026-12-02T00:15:00Z",
  "tracking_number": "TRACK-123"
}
```

Allowed event types are `shipment.preparing`, `shipment.shipped`, and `shipment.delivered`. A shipped event requires a tracking number. The carrier is derived from the provider path, not trusted from the body. Event timestamps must be RFC3339 and cannot be more than five minutes in the future.

## Delivery and processing

- The event inbox row and its `order_shipment_outbox` publication intent are committed in the same MySQL transaction. The HTTP request never publishes directly to RabbitMQ.
- The unique `(source, external_event_id)` key makes retries idempotent. Reusing an event ID with a different normalized payload returns HTTP 409.
- The `order-outbox` relay publishes pending rows to the dedicated `shipment_events` Messenger transport and marks them published. If the process crashes after RabbitMQ confirms delivery but before the database commit, it may publish again; the inbox handler is idempotent, so delivery is at-least-once.
- A RabbitMQ outage leaves the outbox row pending. The relay retries automatically; a successfully persisted webhook can therefore be acknowledged with HTTP 202 without requiring RabbitMQ to be available at that instant.
- Deferred events are re-armed in the same transaction that applies their predecessor, so a process crash cannot strand them between the state update and republishing.
- The `order-worker` consumes the queue and `order-outbox` publishes pending rows in the `commerce` compose profile.
- The handler locks the event and order, applies only legal transitions on paid orders, rejects stale events, defers valid future transitions until their prerequisites arrive, and writes shipment history in the same database transaction.
- Unsupported or regressive transitions are retained with `processing_status=ignored`; valid but premature transitions use `processing_status=deferred` and are replayed after a preceding transition is applied.
- Shipment metadata becomes immutable after carrier handoff.

Run the commerce migration service before starting the webhook flow:

```sh
docker compose --profile commerce run --rm order-migrate
docker compose --profile commerce up -d order-service order-worker order-outbox
```

The current implementation provides a generic HMAC contract. Production carrier adapters must verify each carrier's official signature format and map its event vocabulary before forwarding events to this endpoint.
