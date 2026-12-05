# Integration Service — foundation

Symfony 7.4 / PHP 8.4, isolated MySQL database, shared Keycloak security and Kong routing.
GET /api/integration/admin/connectors requires ROLE_PLATFORM_ADMIN. All six entries are explicitly planned capabilities, not live adapters.
Connections can now be created and listed; Shopware OAuth client credentials can be tested. Jobs are not executed yet.

Next: update/delete/activation, audit, connector adapters for data sync, durable job processing, mapping and idempotent domain commands. No direct writes into other services' databases.

## Connection framework
Set INTEGRATION_CREDENTIAL_KEY to 64 hexadecimal characters (32 random bytes); back it up securely. Set INTEGRATION_ALLOWED_HOSTS to comma-separated public HTTPS hostnames. No redirects, proxies, private IPs or arbitrary ports are permitted. DNS is pinned for the outbound request. Keep debug disabled. The key must remain stable; rotation is not implemented.

- GET /api/integration/admin/connections
- POST /api/integration/admin/connections with name, connector=shopware, endpoint (HTTPS origin), credentials {client_id,client_secret}
- POST /api/integration/admin/connections/{id}/test

The test checks OAuth token acquisition only, not product or order permissions. Secrets and tokens are never returned by these endpoints. New connections are disabled until activation is implemented. No real data synchronization is performed.
