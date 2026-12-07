# Bro World Connect — pilot release gates

Do not enable public registration or payments until the following are verified against the deployed revision.

- Run integration-service PHPUnit and Symfony container/router lint; verify all SaaS migration namespaces match the configured migration path and test upgrades on a disposable MySQL database.
- Run frontend Node tests and shop/admin Vite builds; verify registration, logout, organization switching, error handling and no cross-identity cache exposure.
- Verify Kong customer routes and Keycloak audience/issuer checks; anonymous requests must fail.
- Test two real test identities and two organizations with separate connections; cross-tenant IDs must be denied, including job, import, worker, outbox, search and downstream catalog/inventory paths.
- Keep SAAS_CUSTOMER_READ_ENABLED and SAAS_REGISTRATION_ENABLED at 0 until the relevant gates pass; explicitly propagate flags into the integration-service container before enabling.
- Add registration rate limits, abuse protection and an onboarding recovery/idempotency policy before public signup.
- Verify Stripe sandbox customer provisioning, webhook delivery, duplicate and out-of-order events, checkout expiration, cancellation, and portal behavior. Never use sandbox data to grant production rights.
- Keep live billing off until tenant isolation, operational monitoring, backup/restore, tax handling, legal terms and payment reconciliation are validated.

The registration form creates pending records only. Connector creation, team invitations, production billing and tenant-scoped downstream synchronization are not released.
