# Membership administration

Internal application service only. No customer mutation routes are enabled.

Only owners of pending or active organizations can change non-owner roles or remove non-owner members. All owner memberships are immutable through this service, deliberately protecting the last owner without implementing ownership transfer. Every mutation locks the organization before membership rows. Removal also revokes pending invitations for that exact identity. Successful changes are audited in the same transaction; unchanged roles do not generate events.

Audit records contain identity-provider identifiers but no tokens or credentials. Do not expose raw audit rows to clients; implement scoped and redacted views, retention policy and access logging first.

Release gates: real MySQL transaction rollback and concurrency tests, verified directory resolution, member identifiers safe for API use, feature flags, rate limits, invitation audit coverage and frontend permission tests. Ownership transfer is intentionally unsupported.
