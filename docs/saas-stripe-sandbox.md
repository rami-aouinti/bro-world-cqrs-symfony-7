# Stripe sandbox integration — phase 1

Internal parameter builders only. No external API calls, routes, live keys or payment activation in this phase.

Configure three distinct recurring EUR monthly Stripe test prices (49, 149, 499 EUR as proposed). Verify the actual amount, currency, interval, active flag and test environment server-side against Stripe before checkout. Keep test secrets in a secret store, not Git or the browser. The portal origin must be a deployment-controlled HTTPS URL.

Next: install official stripe/stripe-php with a regenerated Composer lock; bind configuration only behind a disabled-by-default feature flag. Resolve customer IDs from an authorized organization, never the request. Store checkout attempts and idempotency keys; prevent multiple subscriptions. Use official SDK signature verification on raw request bytes with a separate test endpoint secret. Reject live events. Reconcile subscription state against Stripe, bind it to a known customer and subscription, and serialize updates with the organization lock. Do not grant access on redirect or client metadata. Integrate the existing billing event registry only after signature verification and reconciliation. Test on a disposable database before enabling any public endpoints.

References: https://docs.stripe.com/api/checkout/sessions/create and https://docs.stripe.com/webhooks/signature
