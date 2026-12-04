# Recommendation Service

Status: foundation only. Symfony 7.4 / PHP 8.4 / MySQL 8.0.33 / Broadway / Shared Core / Messenger CQRS. Business capabilities listed below are planned, not implemented.

## Architecture

Domain: event-sourced Probe aggregate and serializable ProbeRecorded event. Application: RecordProbe command and GetProbe query, handlers registered by SharedCoreBundle on separate Messenger buses. Infrastructure: Broadway DBAL event store and synchronous SQL read projection in one transaction. UI: secured REST controller. The probe is technical, not a business entity. No cross-service database access. No external messaging, production business writes or automatic integrations yet.

## Local startup

From repository root, after core platform startup:

```bash
bash scripts/platform-recommendation-up.sh
```

Profile: recommendation. Database: recommendation_db. Persistent volume and generated credentials in .env.microservices. The shared runtime Dockerfile builds the service using its own Composer lock. Composer package metadata is inherited from the current platform template to retain a valid lock; rename it when refreshing the lock deliberately.

```bash
dc() { docker compose --env-file .env.microservices -f compose.microservices.yaml "$@"; }
dc --profile recommendation ps
dc exec -T recommendation-service curl -fsS http://127.0.0.1:8080/health/live
dc exec -T recommendation-service curl -fsS http://127.0.0.1:8080/health/ready
bash scripts/enterprise-service-qa.sh recommendation
```

Shared health checks: liveness reports PHP/service identity; readiness checks database connectivity, not all external dependencies. API via Kong: GET/PUT /api/recommendation/admin/probes/{uuid}; only platform.admin token allowed; PUT is idempotent, GET returns 404 if absent. This is a technical CQRS smoke endpoint; never send customer or financial data. Current introspection uses existing user-api client; dedicated service identities/scopes must precede production use.

## Business roadmap

- Related products.
- personalized recommendations with consent.
- co-purchase projections.
- popularity ranking.
- browsing history.
- cross-sell and up-sell.
- behavior-based ranking and offline evaluation.
- cold-start fallback.

## Integration design

Use versioned integration events, transactional outbox/inbox and idempotent consumers. Keep authoritative data with its owning bounded context. Define business commands, aggregates, invariants, value objects, read models, authorization, error contracts and retention before enabling business endpoints. No automatic connections to existing services in this scaffold. Future event contracts and exact status transitions must be agreed before integration.

## Quality and operations

Unit tests for event recording and invalid UUID. PHPStan level 1, PHP/YAML lint and Composer validation via shared QA script. Logs use shared Monolog configuration. Future business contract/integration tests, metrics, k6 workloads, alerts and dashboards must be added alongside real use cases. Runtime validation is required. Broadway dependencies are abandoned upstream; migration strategy should be tracked.

## Best sellers

`GET /api/recommendation/public/products/best-sellers` returns up to ten product IDs ranked by gross paid units, then paid-order count and product ID. Refunds do not reduce this gross-sales metric. The sales projection uses a separate transactional inbox identity so historical paid-order events can be replayed without incrementing co-purchase counts twice. Run the new migration before starting updated consumers; replay retained published order reporting events with `app:order:reporting:replay` (dry run by default, `--apply` to publish, paginate with `--after`). Do not truncate the inbox. Enable and publish the Best sellers section from Homepage Admin for existing saved layouts. Catalog hydration excludes unavailable IDs; no synthetic rankings are generated.
