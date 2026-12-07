# Bro World Connect — SaaS foundation

The organization and subscription registries are internal scaffolding, not a production-ready SaaS. No existing integration API is exposed to customers.

## Trust boundaries

- Derive issuer and subject from verified OIDC authentication only. Never accept identity from a request header or body.
- Resolve active membership on every tenant operation. A tenant UUID is a selector, not authorization.
- Existing integration admin routes stay platform-admin-only.
- Before customer routes are enabled, scope connections, credentials, mappings, jobs, schedules, staging, imports, webhooks, events and downstream resources by organization; reject cross-tenant references and test background execution.
- Do not silently attach existing demo data to a new organization.
- Enforce quotas transactionally, including concurrent creation requests.
- Subscription access requires an eligible status and a future UTC access deadline. No payment or webhook integration is present yet. Never accept payment status from the browser.
- Verify signed billing webhooks, deduplicate provider events, reconcile out-of-order events with provider state, and keep secrets outside source control.

## Release gate

Run integration PHPUnit and migration checks on a disposable MySQL database. Test cross-tenant reads/writes, disabled membership, revoked credentials, concurrent quotas and billing event replay before exposing customer routes. Back up production data before migrations. Current changes add tables and domain types only; no new containers or public routes are required.

Initial commercial plan prices and limits are hypotheses, not live Stripe prices. Review VAT, contracts, retention and hosting requirements before accepting paying customers.
