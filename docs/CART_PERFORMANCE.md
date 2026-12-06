# Cart performance — compact deployment

## Changes
- Reuse the locked cart snapshot for idempotent writes.
- Skip unnecessary segment page queries when the offset is outside the result count.
- Skip PHP bootstrapping in the compact recovery worker when recovery is disabled.
- Skip new recovery candidate discovery when no consent is active; preserve reconciliation of existing deliveries.
- Add aggregate diagnostics and index inspection without exposing customer identifiers or email addresses.
- Add unit tests for persistence, segment pagination, purchase subtraction, replay and consent guards.

## Validation
Run PHPUnit with development dependencies in the Cart service environment.
The replay tests mock DBAL; actual MySQL concurrent writes, unique constraints,
transaction rollback, RabbitMQ redelivery and notification eligibility require
integration tests. No schema migration is introduced.

Do not enable recovery merely to benchmark it on production.
Use an isolated environment with a test notification sink for opt-in and
revocation tests. Keep the existing 60-second polling interval when enabled:
the current workload does not justify additional adaptive delays.

## Compact rollout
From the repository root with the compact dcpall alias configured:

```bash
git pull --ff-only origin main
python3 scripts/platform-compact.py prepare
dcpall config --quiet
dcpall build cart-service
dcpall run --rm --no-deps --entrypoint php cart-service bin/console lint:container
dcpall run --rm --no-deps --entrypoint php cart-service bin/console app:cart:diagnostics --indexes
dcpall up -d --no-deps --no-build --force-recreate --wait --wait-timeout 180 cart-service
dcpall up -d --no-deps --no-build --force-recreate cart-purchase-consumer
dcpall up -d --no-deps --no-build --force-recreate cart-recovery-worker
dcpall ps cart-service cart-purchase-consumer cart-recovery-worker
dcpall logs --tail=20 cart-purchase-consumer cart-recovery-worker
```

Check configured recovery status before rollout. If enabled, avoid interrupting
an active recovery cycle. If disabled, the worker should sleep without starting
PHP. Changing the environment requires recreation.

No shared-core-bundle changes, database migrations, additional indexes or
new containers are needed. Do not remove orphan containers or old database
volumes. Keep existing Inventory and Catalog compact markers.

## Benchmark
Compare aggregate diagnostics, container CPU/RSS and process counts.
A disabled recovery worker should have no PHP child processes.
A single idle CPU snapshot is not a throughput or latency benchmark.
Measure real cart operations and concurrent writes in a test environment.
