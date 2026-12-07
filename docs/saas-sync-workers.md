# Tenant synchronization workers — pilot only

The opt-in compose.saas-sync.yaml overlay defines a consumer and an outbox publisher. Both are disabled by default (SAAS_TENANT_SYNC_ENABLED=0). Do not add the overlay to the default production stack or enable it before integration tests.

Resource ceilings: consumer 256 MiB / 0.5 CPU, publisher 192 MiB / 0.25 CPU. The publisher polls every 15 seconds. The consumer uses a 128 MiB Messenger memory threshold and a one-hour time limit; these thresholds are checked between messages.

Before rollout:
- Validate merged Compose configuration, image resolution and shared database routing under the compact production generator. The overlay currently extends local Compose service definitions; it does not itself configure GHCR tags.
- Validate Symfony container compilation, migrations, AMQP topology and duplicate delivery on MySQL/RabbitMQ.
- Wire the API service's tenant sync feature flag and implement authorized enqueue/read endpoints.
- Ensure rotation/deletion and active sync execution cannot overlap unsafely.
- Implement interrupted-job reconciliation and bounded retry semantics. A crashed running job must not be blindly reset while its original worker may still be alive.
- Verify tenant credential key separation and external endpoint allowlist.

The current failure transport is for Messenger failures, not a complete business retry mechanism. A provider failure is currently recorded as failed by the runner. No scheduler or automatic recovery worker is included yet.
