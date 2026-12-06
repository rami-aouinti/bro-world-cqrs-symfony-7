# Compact production deployment (Strato)

Compact mode preserves the production Compose model, service names, database names, application credentials, RabbitMQ, Keycloak PostgreSQL, volumes, and business functionality. It replaces the dedicated MySQL servers with mysql-shared (MySQL 8.0.33, same version as source). This increases the shared database failure domain; it is intended for a small VPS, not HA. Enterprise deployment remains unchanged.

## Before maintenance

Use Python 3.9+ and Docker Compose v2 with config --format json and up --wait. Run as the existing Docker administrator, from the repository root. Ensure enough disk space for backups and restored data; keep an independent off-host backup. Disable external writers and scheduled jobs outside the Compose project. Stop any active one-off jobs. Do not remove old containers or volumes. Do not run down -v, volume prune, or --remove-orphans.

```bash
git pull --ff-only origin main
python3 scripts/platform-compact.py prepare
python3 scripts/platform-compact.py compose config --quiet
df -h / /var/lib/docker
docker ps --filter label=com.docker.compose.project=bro-world-platform --format '{{.Names}}'
```

Preparation generates configuration under /var/lib/bro-world-compact by default. It compares the original and new resolved service sets, dependencies and environment variables without printing their contents. The root secret is randomly generated, stored with mode 0600, and limited to localhost. Do not copy secret files into Git or paste them into support chats. No running containers change during prepare.

## Maintenance window (site and workers offline)

```bash
python3 scripts/platform-compact-migrate.py migrate --maintenance-confirmed
```

This checks database credentials, distinct schema and user names, free disk space, absence of scheduled SQL events, and the absence of unknown/one-off running project containers. It stops all non-MySQL project services, then dumps each database with routines, triggers, events and GTID handling. It stops old MySQL servers one at a time to free resources, creates mysql-shared, restores backups, verifies SHA-256, table manifests, exact table row counts and application account schema visibility. Old volumes are retained; backups and migration.json are under /var/lib/bro-world-compact.

This is an offline migration, not live replication. Do not start applications from a second shell during maintenance. Inspect the migration manifest and copy the SQL backups to independent secure storage before proceeding. Row-count checks are not a full business-level consistency check.

If any error occurs before start, inspect logs and migration.json. To recover the original deployment before any shared application writes:
```bash
python3 scripts/platform-compact-migrate.py rollback
```
This stops mysql-shared and starts the original running services. It does not erase the new data or backups. A new migration attempt requires reviewing and archiving the previous migration state and shared volume; do not delete them blindly.

## Cutover

Only after a successful restore and backup review:
```bash
python3 scripts/platform-compact-migrate.py start
```
The script records that writes may occur before starting previously active applications. It does not rebuild images. It never automatically switches back to stale original databases after this point. If startup fails, fix the compact deployment or reconcile new writes before restoring any old snapshot.

Use the compact wrapper from then on:
```bash
alias dcpcompact='python3 /opt/projects/bro-world-cqrs-symfony-7/scripts/platform-compact.py compose'
dcpcompact ps
dcpcompact logs --tail=80 mysql-shared
docker stats --no-stream
free -h
vmstat 1 20
```
Never use the old dcpall alias to start services after cutover: it targets the old database instances. Do not start all profiles indiscriminately; maintenance and fixture services must remain explicit. For future releases, regenerate with prepare, validate with config --quiet, and recreate only targeted services. If additional microservices are added, provision their schema and user explicitly before starting them.

## Tuning

- MySQL: shared 256 MiB InnoDB buffer pool, 150 maximum connections, 16 MiB per temporary table limit, 30-second health check; no published MySQL port.
- Application healthchecks: 60 seconds where the old interval was 5 or 10 seconds. RabbitMQ keeps the production 30-second healthcheck and existing Erlang settings.
- Outbox: common bind-mounted loop, 2/4/8/16/30-second idle/error backoff; positive known publication counts retry after 2 seconds; unknown output uses 15 seconds. Only the known Broadway deprecation and idle summary are filtered on successful idle cycles. This is not a permanent Symfony worker or a dependency upgrade.
- Messenger: 2-second idle sleep for recognized list-form consume commands.
- Catalog export and media polling: 15 seconds.
- Apache prefork: one initial worker, maximum four request workers per Symfony HTTP service. This stack uses mod_php rather than PHP-FPM.
- Prometheus: 60-second scrape interval; existing Elasticsearch heap of 512 MiB is retained initially.
- Docker JSON logs: 10 MiB x 3 files per service unless already configured.

Measure CPU pressure, swap activity, response times, queues, and business operations after cutover. MySQL consolidation alone does not guarantee that 2 vCPUs and 3.7 GiB RAM are sufficient.

## Validation checklist

Check authentication, catalogue browsing, checkout, inventory reservation, payment, invoice generation, admin reporting, background jobs and queue consumers. Confirm only mysql-shared is running for business SQL; Keycloak PostgreSQL remains independent. Retain all original volumes until independent backup recovery and post-cutover acceptance are verified. No database or application version upgrade is included.
