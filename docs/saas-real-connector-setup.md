# Shopware real setup form

The form is mounted only when the authenticated draft list reports create_enabled=true. Credentials are uncontrolled password fields, cleared immediately on submission, never persisted to browser storage or query caches. The request uses the existing account-bound API helper. Ambiguous failures require refreshing the list before another attempt. Browser password managers and developer tools are outside application control.

The server still enforces membership, subscription, quota, approved HTTPS origin and a separate encryption key. Creation does not trigger a test or synchronization. Keep production flags disabled until request tracing/redaction, edge rate limits, environment propagation, lifecycle operations and end-to-end testing are verified.