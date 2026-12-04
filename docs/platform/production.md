# STRATO / Plesk deployment (existing Core stack)

This procedure updates an existing initialized Core stack, not a fresh installation. Keep the existing .env.microservices and volumes. Do not use down -v. Local Compose defaults are unchanged.

1. Configure DNS, Plesk TLS and Apache HTTPS reverse proxies: shop -> 127.0.0.1:5173, api -> 127.0.0.1:8100, auth -> 127.0.0.1:8081. Preserve Host, set X-Forwarded-Proto https and X-Forwarded-Port 443; exclude /.well-known/acme-challenge/. Restrict access to Keycloak administration as appropriate. Do not expose Docker infrastructure ports.
2. Copy .env.production.example to .env.production and adapt the public URLs. Keep secrets in .env.microservices. The production overlay uses the same Compose project and volumes.
3. Run bash scripts/platform-production-up.sh from the repository. This builds the frontends sequentially, renders the trusted Shop origin into the mounted theme, updates the existing realm, then recreates the Core services and workers. It intentionally does not deploy optional commerce services on a small VPS.
4. Verify public HTTPS, realm discovery, anonymous API 401, browser login and admin role enforcement. Watch free -h, vmstat and docker stats.
5. The frontend uses same-origin /api routes through Shop nginx. Symfony introspection remains on the private HTTP Docker network; OIDC_ALLOW_HTTP is retained for that transport. Public Keycloak uses TLS termination at Apache.
6. Existing Certbot imports in Plesk need a deploy hook to refresh the Plesk certificate after renewal. Do not disable certificate validation.
7. For future operations always use both Compose files and both env files. Local development continues to use the original file alone. Optional profiles need separate migrations and resource review; local demo scripts and fixtures are not production deployment tools.

This configuration is not a full production security audit. Verify trusted proxy headers, admin access, backups, certificate renewal and absence of demo credentials before exposing real customer data.

## Optional public demo fixtures

Only on a dedicated demonstration deployment with no real customers or payments: after feed import and starting Order, Payment, Shipping, Returns and their required workers, run `FIXTURE_CONFIRM_PUBLIC_DEMO=YES bash scripts/platform-seed-commerce.sh --public-demo --running-admin --check-auth`, then repeat with `--users 5 --suppliers 10 --orders 20` instead of `--check-auth`. The runner checks the actual realm issuer, uses the existing temporary client and fake payment provider, and retains fixture data in the existing fixture volume. Never use on a real production store. Start small and monitor memory; do not run concurrent fixture jobs. Local mode continues to require localhost. Fixture users persist; restrict public registration and review demo account access.

## Historical demo invoices

After configuring the fictional Bro World Demo invoice policy, run `php bin/console app:order:invoice:backfill --demo --limit=500` in Order. Add `--apply` only after review. Only German fixture addresses and the fictional seller are accepted; existing invoice requests are preserved. Other countries and tax-rounding exceptions require review. The command creates invoice requests through the transactional outbox, not new payments; it does not generate credit notes for historical refunds or populate the original checkout snapshot. Do not use for real invoices.

## Enterprise demo fixtures

Preview: `FIXTURE_CONFIRM_PUBLIC_DEMO=YES bash scripts/platform-seed-enterprise.sh --public-demo --running-admin`. Add `--apply --probes 5 --notifications 5` to seed six CMS pages (five published), seven sets of technical probes and five fictional emails through Mailpit. Configuration is read-only. Existing pages and probe IDs are preserved. The seven probe-only services do not yet have business fixtures. Use only on a dedicated demo system.
