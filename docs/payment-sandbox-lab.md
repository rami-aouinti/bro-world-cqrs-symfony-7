# Payment sandbox lab

Opt-in local test area at http://localhost:5173/payment-sandbox. Authenticate with Keycloak first. It does NOT settle existing Shop orders. The test amount is fixed server-side at EUR 10.00. Fake PSP needs no credentials; Stripe uses hosted test Checkout and PayPal uses sandbox approval and server-side capture. Neither card numbers nor CVC reach the application.

Add to .env.microservices (do not commit secrets):
```
PAYMENT_SANDBOX_CHECKOUT=1
STRIPE_TEST_SECRET=sk_test_...
PAYPAL_SANDBOX_CLIENT_ID=...
PAYPAL_SANDBOX_CLIENT_SECRET=...
```
Leave unused provider credentials empty. Rebuild payment-service and shop, recreate Kong to reload its declarative configuration. Apply the Payment Service migration before using the lab. Use Stripe official test cards only. PayPal requires a sandbox buyer. Server verifies amount, currency, ownership binding and provider status. The feature is off by default. Hosted checkout was chosen instead of Elements/SDK to avoid new dependencies and keep payment fields with the PSP.

Next lot: connect authorization/capture/cancel/refund to the existing order saga with stock reservation, webhook inbox processing and reconciliation. The current lab deliberately has no effect on order, inventory, billing or notification. Test keys and end-to-end provider calls are required to validate this implementation.

## Persistent attempts

`payment_sandbox_attempts` stores owner-bound attempts; `payment_sandbox_events` records status changes. Retries with the same attempt ID reuse the recorded provider session, while conflicting provider/scenario requests are rejected. The last 50 owned attempts are exposed in the history endpoint. Existing lab sessions created before the migration must be restarted; there is no historical backfill. This remains a separate test journal, not a financial ledger.

Run `docker compose --env-file .env.microservices -f compose.microservices.yaml exec -T payment-service php bin/console doctrine:migrations:migrate --no-interaction` after rebuilding.

## Order saga adapter (fake only)

The existing commercial saga now calls `OrderPaymentGateway` for authorization and capture. The adapter checks order identity, status and exact captured amount; capture retains the original deterministic operation UUID. `FakePaymentProvider` explicitly owns simulated authorization. The commercial API rejects external provider names instead of interpreting them as fake approvals. The sandbox lab remains independent. External authorization, stock reservation expiry, provider capture/cancel/refund and verified webhook reconciliation must be implemented together before enabling Stripe or PayPal for commercial orders. No migration for this adapter change.
