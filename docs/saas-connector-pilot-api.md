# Gated connector pilot API

The customer read flag is required for every route. Draft creation and diagnostic execution additionally require separate disabled-by-default flags SAAS_CONNECTOR_DRAFT_ENABLED and SAAS_CONNECTOR_TEST_ENABLED. SAAS_CONNECTOR_ENCRYPTION_KEY must be a distinct 256-bit hex key, not the platform credential key. SAAS_CONNECTOR_ALLOWED_HOSTS is an explicit operator-managed comma-separated HTTPS host allowlist. No sandbox token is supplied to the SaaS policy.

Routes: GET/POST /api/integration/saas/customer/organizations/{organizationId}/connector-drafts, POST /{draftId}/test, GET /{draftId}/diagnostics. Only eligible owner/admin members may use them. Responses never expose endpoints, credentials, ciphertext or remote response payloads. No configuration update, deletion, rotation or synchronization is enabled yet.

Keep flags off until environment propagation, global rate limiting, reverse-proxy body limits, request and exception log redaction, real Shopware tests, database concurrency tests and lifecycle operations are verified. The frontend preview does not submit secrets.