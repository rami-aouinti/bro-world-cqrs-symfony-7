# Identity-bound invitations

Internal application foundation only. No HTTP routes or email delivery are exposed.

- An owner issues an invitation for a trusted, directory-resolved issuer and subject. An unverified email address is not proof of identity.
- A cryptographically random 256-bit token is returned once; only SHA-256 digest is persisted.
- Invitations expire after 24 hours, are revoked on replacement, and are consumed atomically with membership insertion.
- Issuing and revoking require ownership; ownership cannot be transferred via an invitation.
- Every mutation locks the organization first. Future role-management operations must use the same lock.
- Pending and active organizations are supported; suspended organizations are blocked.
- Before customer exposure: trusted identity resolution, rate limits, secure delivery without token logging, authenticated acceptance, transaction/concurrency tests on MySQL, audit events, cleanup and last-owner protection. Never expose target issuer/subject or token hashes in public listings.
