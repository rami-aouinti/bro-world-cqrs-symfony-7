# Inventory performance and deployment

## Architecture

Inventory keeps its own database schema in shared MySQL. The event store and
transactional outbox remain authoritative. RabbitMQ delivery is at least once.
The projection uses an inbox and checks aggregate versions. No snapshots or
automatic deletion of event history are introduced.

## Before deployment

- Record docker stats, CPU PSI and inventory backlog.
- Verify the backup and retain an external copy.
- Check SHOW CREATE TABLE events for a unique aggregate/version constraint
  and confirm the uuid column used by the optional diagnostics.
- Run the Inventory PHPUnit suite in a development/test environment.
- Do not use the production database for destructive integration tests.
- Do not change the pinned Broadway package without compatibility testing.

## Deployment

From the repository on the compact host:

```bash
git pull --ff-only origin main
python3 scripts/platform-compact.py prepare
python3 scripts/platform-compact.py compose config --quiet
COMPOSE_PARALLEL_LIMIT=2 python3 scripts/platform-compact.py compose build inventory-service
python3 scripts/platform-compact.py compose run --rm --no-deps --entrypoint php inventory-service bin/console lint:container
python3 scripts/platform-compact.py compose run --rm --no-deps --entrypoint php inventory-service bin/console app:inventory:diagnostics
```

Check the output before proceeding. No new schema migration is required by this lot.

Recreate the API first and ensure it is healthy:

```bash
python3 scripts/platform-compact.py compose up -d --no-deps --no-build --force-recreate --wait --wait-timeout 180 inventory-service
```

Then recreate the Messenger consumers on the new image:

```bash
COMPOSE_PARALLEL_LIMIT=2 python3 scripts/platform-compact.py compose up -d --no-deps --no-build --force-recreate inventory-worker inventory-integration-consumer
```

Enable persistent mode and regenerate the compact model:

```bash
touch /var/lib/bro-world-compact/inventory-persistent
python3 scripts/platform-compact.py prepare
python3 scripts/platform-compact.py compose config --quiet
COMPOSE_PARALLEL_LIMIT=1 python3 scripts/platform-compact.py compose up -d --no-deps --no-build --force-recreate inventory-outbox inventory-adjustment-results-outbox
```

The existing cron relay skips availability publishing when the new integration
relay is running. Monitor the workers across multiple cycles and verify a real
stock reservation and integration adjustment in a controlled test.

## Rollback of worker mode

```bash
rm -f /var/lib/bro-world-compact/inventory-persistent
python3 scripts/platform-compact.py prepare
python3 scripts/platform-compact.py compose config --quiet
COMPOSE_PARALLEL_LIMIT=1 python3 scripts/platform-compact.py compose up -d --no-deps --no-build --force-recreate inventory-outbox inventory-adjustment-results-outbox
```

This changes worker execution mode, not database contents. Keep the updated
image. Do not remove old MySQL volumes or use --remove-orphans.

## Retention and performance

Use app:inventory:diagnostics --retention-days=30 for counts, and optionally
--event-store for aggregate sizes after checking the event schema. Retention
is report-only. Keep inbox identifiers, adjustment fingerprints, and event
history until an explicit replay and deduplication policy has been validated.

Compare CPU, resident memory, swap activity, outbox pending counts and
reservation latency under equivalent load. Persistent workers may trade
higher resident memory for less repeated PHP initialization.

## Outstanding validation

Broadway PHP 8.4 deprecations, database-level concurrent reservation tests,
signal handling during publication, long-running connection recovery and
actual end-to-end production smoke tests remain to be verified.
