# Enterprise integration events

New business writes atomically append an outbox row with a deterministic UUID derived from service, record and version. The relay publishes a versioned RecordChanged envelope using RabbitMQ publisher confirms and persistent delivery; failed publication is retried after 60 seconds. Delivery is at least once, not exactly once. Consumers must deduplicate by eventId and check aggregate versions. No customer data or actor identity is included.

The shared enterprise_events topic exchange binds enterprise_audit to enterprise.#. This queue is a temporary audit subscription; do not enable unbounded publication without a consumer or retention policy. No automated inventory, reward or fraud effects are implemented. Existing audit history is not replayed automatically.

Deploy migrations and rebuild each of the seven service images. Run bash scripts/platform-enterprise-outbox.sh --production manually. Schedule only after installing a consumer and verifying broker health. Do not start seven persistent workers on the small VPS.
