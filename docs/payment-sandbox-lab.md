# Payment sandbox lab

Opt-in local test area at http://localhost:5173/payment-sandbox. Authenticate with Keycloak first. It does NOT settle existing Shop orders. The test amount is fixed server-side at EUR 10.00. Fake PSP needs no credentials; Stripe uses hosted test Checkout and PayPal uses sandbox approval and server-side capture. Neither card numbers nor CVC reach the application.

Add to .env.microservices (do not commit secrets):
```
PAYMENT_SANDBOX_CHECKOUT=1
STRIPE_TEST_SECRET=sk_test_...
PAYPAL_SANDBOX_CLIENT_ID=...
PAYPAL_SANDBOX_CLIENT_SECRET=...
```
Leave unused provider credentials empty. Rebuild payment-service and shop, recreate Kong to reload its declarative configuration. No database migration. Use Stripe official test cards only. PayPal requires a sandbox buyer. Server verifies amount, currency, ownership binding and provider status. The feature is off by default. Hosted checkout was chosen instead of Elements/SDK to avoid new dependencies and keep payment fields with the PSP.

Next lot: persist provider attempt records, connect authorization/capture/cancel/refund to the existing order saga with stock reservation, webhook inbox processing and reconciliation. The current lab deliberately has no effect on order, inventory, billing or notification. Test keys and end-to-end provider calls are required to validate this implementation.
