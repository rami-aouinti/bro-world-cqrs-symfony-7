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
