# Catalog performance — compact deployment

## Changes
- Prometheus metrics use six queries rather than fourteen.
- Offline Elasticsearch reindex uses batches of 200 with per-item error checks.
- Public product hydration skips responsive variants when no uploaded media exists.
- Hybrid relevance sorting avoids duplicate candidate parameters.
- Pricing observation reports duration, throughput and peak PHP memory.
- Optional targeted pricing scans preserve per-product transactions and periodically run a full reconciliation.
- Optional media/export batches process up to five/three jobs per invocation.
- Integration result outbox reports publication counts for adaptive polling.
- Diagnostics expose backlogs, event stream statistics and existing indexes.

## Deployment prerequisites
Run the Catalog PHPUnit suite in a development environment and verify the SQL
candidate selection against a dedicated MySQL test database. Check new,
unchanged and changed products, currency changes, active, expired, disabled
and scheduled promotions. Check full and targeted scan equivalence at a
controlled observation time. No schema migration is introduced by this lot.

On the compact host, leave optional markers absent for the initial rollout.
Do not delete the old MySQL volumes or use --remove-orphans.

```bash
git pull --ff-only origin main
python3 scripts/platform-compact.py prepare
dcpall config --quiet
COMPOSE_PARALLEL_LIMIT=2 dcpall build catalog-service
dcpall run --rm --no-deps --entrypoint php catalog-service bin/console lint:container
dcpall run --rm --no-deps --entrypoint php catalog-service bin/console app:catalog:diagnostics --event-store --indexes
dcpall up -d --no-deps --no-build --force-recreate --wait --wait-timeout 180 catalog-service
```

Check pending/running media and export jobs before stopping their workers.
Recreate Catalog consumers and workers in small groups on the new image.
Do not run a destructive search reindex as part of normal deployment.

## Smart pricing pilot
Stop catalog-pricing-observer before running comparison scans to avoid
overlapping scans. Both full and targeted observation commands may write
price history and publish outbox records; they are not read-only benchmarks.
Use a test database for equivalence validation. Review the existing indexes
and EXPLAIN of the candidate query before enabling targeted mode.
Once validated:

```bash
touch /var/lib/bro-world-compact/catalog-smart-pricing
python3 scripts/platform-compact.py prepare
dcpall config --quiet
dcpall up -d --no-deps --no-build --force-recreate catalog-pricing-observer
dcpall logs --tail=30 catalog-pricing-observer
```

The first scan is full; targeted scans follow, with full reconciliation
approximately every 30 minutes after completion. The scan interval is 60
seconds after completion, not a fixed wall-clock schedule. Observe the
duration, scanned count, changes and memory. Short-lived price changes
between observations may not be recorded, as with the original polling.

## Media/export pilot
After active jobs have completed and the new image is validated:

```bash
touch /var/lib/bro-world-compact/catalog-batch-jobs
python3 scripts/platform-compact.py prepare
dcpall config --quiet
COMPOSE_PARALLEL_LIMIT=1 dcpall up -d --no-deps --no-build --force-recreate catalog-media-worker catalog-export-worker
```

The PHP memory guard is checked between jobs, not during a job. Compare
RSS, swap activity, job throughput and failure counts.

## Rollback of optional modes
Remove the corresponding marker, regenerate the model, validate it and
recreate only the corresponding workers. No database rollback is needed.
Do not recreate workers in the middle of active exports or media processing
unless interruption is acceptable.

## Outstanding
Actual SQL index inventory, EXPLAIN plans, PHPUnit execution, MySQL and
Elasticsearch integration tests, cache metrics and production load testing
remain necessary. Keep live index verification and refresh semantics.
Do not purge catalog_outbox: new arrivals currently depend on its history.
The search reindex command resets the live index and requires maintenance.
