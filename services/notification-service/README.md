# Notification Microservice

Standalone Symfony/PHP 8.4 service. No automatic registration, order or campaign integrations. CQRS separates command and read handlers, using one MySQL database. The notification_jobs table is represented by notifications; notification_events records state transitions, not a replayable event-sourced aggregate.

## Start

From repository root, against the existing running platform:

```bash
bash scripts/platform-notification-up.sh
```

Profile notification starts MySQL, Mailpit, Mercure, API, worker; migrations run explicitly. Kong is recreated. Existing volumes are preserved. Mailpit is local-only http://localhost:8025 and Mercure is http://localhost:3001/.well-known/mercure. Health checks are DB readiness only. Publisher/subscriber keys are generated separately. No anonymous Mercure subscription is enabled. Do not expose keys in frontend code.

## API through Kong

All endpoints require a Keycloak platform.admin bearer token for this MVP. Existing user-api client is reused for introspection. Create dedicated scoped machine identities before connecting services; never grant global admin to production callers merely to send notifications. Caller owns its job ID and status queries. No secrets or raw payloads are returned in list/read endpoints.

PUT /api/notifications/{uuid} — 202, same ID/body repeats safely; changed payload/caller 409. GET /api/notifications/{uuid} — status; GET /api/notifications?page=1 — up to 50. Example body:

```json
{"channel":"email","recipient":"customer@example.test","subject":"Welcome to Bro World","body":"Welcome! This is a local example."}
```

Push uses channel push and recipient user identifier (ASCII letters, digits, hyphen, underscore); private topic https://bro-world.local/notifications/users/{recipient}. Subscribe with a short-lived JWT signed using NOTIFICATION_MERCURE_SUBSCRIBER_KEY and mercure.subscribe limited to that exact topic. A production subscriber-token issuer tied to the authenticated user is not yet implemented. Never expose subscriber signing key. Mercure delivery means hub accepted, not device receipt.

SMTP defaults to smtp://mailpit:1025 and test sender notifications@bro-world.local. Mailtrap is hosted: set NOTIFICATION_SMTP_DSN to the SMTP URL from the Mailtrap account, percent-encode credentials, use TLS and a suitable NOTIFICATION_FROM. No real email delivery by default. Local SMTP is not authenticated. No template editor, marketing consent list, unsubscribe mechanism or bulk campaign API yet; use only authorized test messages.

## Reliability

Queue insert and audit transition are atomic. Workers lease jobs for 90 seconds using FOR UPDATE SKIP LOCKED. Five attempts, exponential delays; terminal payload is erased. Status sent means accepted by transport, not delivered to recipient. At-least-once delivery: crash between external acceptance and DB completion can duplicate delivery. Stable email Message-ID and Mercure ID aid deduplication but are not exactly-once guarantees. Terminal rows/history are retained; add a retention policy before production. No manual failed retry because terminal payload is erased. No RabbitMQ/Temporal dependency for queue processing. Logs contain IDs/channel/attempt only.

## QA

```bash
bash scripts/notification-qa.sh
export NOTIFICATION_TOKEN='...'
bash scripts/notification-smoke.sh
k6 run -e NOTIFICATION_TOKEN="$NOTIFICATION_TOKEN" scripts/notification-load.js
```

QA lints PHP/YAML, PHPUnit, PHPStan level 2. CI runs static/unit checks. Smoke expects a local admin token; it writes test jobs and verifies SMTP/Mercure acceptance and idempotency, not subscriber delivery. k6 uses only test push jobs; p95 <300ms API latency target, failure rate <1%. Run in local test environment. Monitoring: start scripts/catalog-monitoring-up.sh, recreate Prometheus/Grafana if already running. Notification Overview dashboard; internal metrics path /api/internal/notification/metrics, not routed through Kong. Metrics expose channel/status counts and transition counters, no PII. Runtime, load and CI validation required.


## Delivery operations and alerts

Admin-only GET endpoints: /api/notifications/operations/overview, /api/notifications/operations/analytics?hours=24 (also 168 or 720), and /api/notifications/operations/{uuid}/timeline. Apply migration Version20261207213400 before deploying the new worker and metrics endpoint. The internal scrape endpoint must remain inaccessible from public ingress; verify Kong and host port exposure.

The notification dashboard includes due backlog, expired leases, oldest due age, rolling one-hour failure categories, measured attempt count and average processing duration. Missing durations are excluded. Sent means transport acceptance, not recipient receipt. Retry outcomes are not terminal jobs. The lifetime event counter assumes append-only history; revisit rate alerts if retention is introduced.

Prometheus uses the existing mounted saas-sync-alerts.yml rule file. Initial thresholds: scrape down 5m, expired leases 5m, due backlog >50 for 10m, oldest due >300s for 5m, >=10 transport errors per rolling hour for 5m, mean measured duration >5s with >=10 measurements for 10m, terminal failure ratio >10% with >=10 outcomes in 30m for 10m. Tune thresholds using production baseline. Alert rules do not imply Alertmanager delivery.

When alerted, inspect service/worker logs and container restart/OOM status, then verify DB readiness and queue age. For transport failures, check SMTP/Mercure connectivity and credentials without printing secrets. For consent errors, check the consent dependency; do not bypass consent. Do not manually clear leases or replay terminal rows. Expired leases are indirect symptoms, not individual worker heartbeat telemetry.

Validate PHP tests with composer test in the notification development environment, and run promtool check rules /etc/prometheus/saas-sync-alerts.yml inside the Prometheus container before reloading rules. Confirm rule health and scrape status after deployment.

### Delivery worker telemetry

The delivery command reports observed idle/busy/stopped state, PHP allocated memory and aggregate handled/error counters to Redis every ten seconds or on state transitions. Redis failures are best effort and back off for 30 seconds; delivery does not depend on telemetry. Observations older than 120 seconds are stale; records expire after 180 seconds. Worker identity is internal and never a Prometheus label. The fleet view is limited to 255 observed records; beyond that telemetry is reported unavailable. Counters may reset after Redis eviction. Handled means the queue loop returned true, not successful delivery. State describes the last observed loop activity, not an in-flight transport heartbeat; long calls can become stale. The invoice Messenger consumer is not included. SIGTERM/SIGINT drain the current iteration when pcntl is present; Docker's stop grace period remains the upper bound. Without pcntl, normal command expiry still records stop but external termination may not. Validate Redis connectivity, scrape and graceful shutdown in staging before production.

## Multi-channel foundation

NotificationChannel defines email, push, sms, webhook and in_app. Only email and push are active; the remaining values are reserved and rejected by the factory until their transports, authorization and delivery policies are implemented. The active channel list drives monitoring. Channel-specific metadata is rejected on other channels, and invoice metadata is internal-only. No provider credentials or additional outbound network access are introduced in this phase.

### SMS sandbox (opt-in)

Set NOTIFICATION_SMS_SANDBOX_ENABLED=1 in a test environment and recreate the notification API and delivery worker together. Default is off. Only platform admins may submit SMS through REST. Use channel sms, recipient in E.164 syntax, subject and body (maximum 480 Unicode characters; this is not a carrier segment limit). The provider logs only the job ID and never sends an external SMS. A sent status for SMS means simulated acceptance, not carrier delivery. Drain sandbox jobs before disabling; outstanding jobs will otherwise retry and eventually fail. Never enable on a live customer workflow. Real provider adapters and consent policies are not implemented. Existing email and push remain unchanged.

### Real SMS adapter contracts (not enabled)
Twilio and Vonage REST adapters are implemented behind SmsHttpClient and tested with mocks. They are intentionally not registered in the production container: persisted sandbox jobs must never be routed to real providers by a configuration switch. Before enabling real delivery, add explicit per-job delivery mode, consent policy, provider reference persistence, reconciliation of ambiguous outcomes and operational spending limits. HTTP 429 and explicit Vonage throttling can be retried; timeouts, 5xx and partial acceptance are treated conservatively as unknown outcomes and are not automatically retried. Provider responses and credentials are not logged. No delivery receipts are implemented. The sandbox remains the only configured provider.

### Persistent SMS delivery mode

Migration Version20261207221000 adds a server-owned delivery_mode column and backfills existing SMS jobs as sandbox. Other channels retain NULL. New SMS jobs are sandbox-only; API clients cannot set delivery_mode. The queue rejects live SMS objects and the worker fails closed for non-sandbox SMS rows. Sandbox transport also rejects live objects before provider invocation. Existing sandbox payload hashes are unchanged, preserving idempotent submissions after migration. The mode remains visible in the admin timeline after terminal payload redaction. Stop notification API and delivery workers before migrating, then deploy compatible images together; do not run old writers after migration. Live providers remain unregistered. Provider references, consent, quota enforcement and reconciliation are still prerequisites for enabling real delivery.
