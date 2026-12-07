# Invitation mutation API (disabled by default)

Set SAAS_INVITATION_WRITE_ENABLED=0 in production until release validation is complete. Two authenticated POST routes exist under /api/integration/saas/customer/organizations/{organizationId}/invitations:

- /accept: JSON body containing only token. Recipient identity is derived from the verified access token, not request data. Invalid, expired, used, revoked and mismatched invitations return a generic denial.
- /{invitationId}/revoke: owner-only, idempotent no-content response.

No public invitation issuance route exists. Token delivery and trusted directory resolution are not implemented. Do not put invitation tokens in URL query strings, analytics, application logs or browser persistence. Before activation verify request-body log redaction, Kong rate limits, flag propagation, MySQL rollback and concurrency behavior, invitation lifecycle audit coverage and authenticated end-to-end tests.
