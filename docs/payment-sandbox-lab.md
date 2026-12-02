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

## Stripe manual authorization

Choose Manual authorization in the sandbox lab. Hosted Checkout creates a manual-capture PaymentIntent. The return status checks the bound intent and exact authorized amount; an authorized intent is not a successful captured payment. Capture or cancel from the owned attempt history. Operations use stable provider idempotency keys and verify the resulting intent before persisting a terminal state. A retry after a provider success and local database failure reconciles the already terminal intent. Existing automatic Stripe Checkout remains unchanged. No new schema migration is required. Only full capture is supported in this lot; external refunds, expiry reconciliation and commercial Order Saga integration remain separate work.

## PayPal manual authorization

The manual option creates a sandbox order with intent AUTHORIZE. The server verifies the order binding, authorizes after buyer approval, reads the actual authorization resource, and exposes capture and void actions. The full EUR 10.00 capture is verified against the provider order and authorization. Stable request IDs protect retries. Eventual provider visibility can require another status check; no commercial order is mutated.

## Refunds and recovery

The refund journal reserves pending/unknown amounts before any provider call. Full and partial refunds are available for Fake, Stripe test and PayPal sandbox captures. A repeated operation UUID must retain the same amount. Unknown outcomes stay reserved; after one hour without a provider refund reference the system refuses to resubmit automatically. Known pending refunds can be refreshed from the history. Customer-owned pending payments can be refreshed without the original callback URL. Apply the new migration before using this version. No commercial orders or invoices are changed. Provider-side external refunds and automatic webhook reconciliation are not yet imported into the journal.

## Verified webhook jobs and reconciliation

Supported signed Stripe Checkout and PayPal order events enqueue deduplicated reconciliation jobs in the same DB transaction as the existing inbox. Only the provider reference is retained; provider status is fetched through the existing owner-bound service rather than trusted from the webhook. Unmapped events remain audit-only. Run `php bin/console app:payment:sandbox:reconcile` in payment-service to process jobs and poll pending attempts and refund operations; repeat via a scheduler if desired. The batch is bounded and mutually exclusive, with delayed retries and last-check timestamps. Unknown refund operations beyond the retry window require manual investigation. No raw webhook payloads or credentials are persisted. Apply the migration first. This does not yet update commercial orders or import refunds created outside Bro World.
