# Integration Service — foundation

Symfony 7.4 / PHP 8.4, isolated MySQL database, shared Keycloak security and Kong routing.
GET /api/integration/admin/connectors requires ROLE_PLATFORM_ADMIN. All six entries are explicitly planned capabilities, not live adapters.
The connection and job tables are reserved for the next implementation slice. No external credentials or network requests are accepted yet.

Next: encrypted credentials, explicit endpoint allowlist and SSRF controls, connection CRUD, Shopware adapter, durable job processing, mapping and idempotent domain commands. No direct writes into other services' databases.
