# Keycloak invitation directory

Internal integration foundation; no public issuance endpoint or service account has been provisioned.

Configure a dedicated confidential Keycloak client with service accounts enabled, standard flow and direct access grants disabled, and only the minimal user lookup permissions needed for exact email queries. Do not grant realm-admin or manage-users. Verify effective permissions in the target realm. The implementation uses HTTPS, disables redirects, bounds response sizes and timeouts, obtains a short-lived client-credentials access token and requires exactly one enabled user with a verified matching email and UUID subject.

DirectoryInvitationService checks owner authorization before lookup and repeats it in the transactional invitation manager. Same-issuer restriction is enforced. Existing tokens and platform-cli credentials are not reused. Recipient lookup and issuance must be rate limited, audited, and protected against email enumeration before public activation. Do not log email query URLs or invitation token bodies. Email delivery and service-account configuration are still required.
