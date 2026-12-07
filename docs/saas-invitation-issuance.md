# Invitation issuance pilot

The authenticated POST /api/integration/saas/customer/organizations/{id}/invitations/issue accepts email and role. A verified Keycloak directory match is required. The owner receives the one-time token in a no-store response for manual private delivery; no email is sent.

Keep SAAS_INVITATION_ISSUE_ENABLED=0 and SAAS_INVITATION_WRITE_ENABLED=0 until rate limiting, secret redaction, dedicated directory service account, verified email and MySQL concurrency tests have been validated. Set SAAS_DIRECTORY_ISSUER, SAAS_DIRECTORY_CLIENT_ID and SAAS_DIRECTORY_CLIENT_SECRET only through protected deployment configuration. Do not log request/response bodies or share invitation codes publicly. Automatic delivery requires a separate durable, protected notification flow.