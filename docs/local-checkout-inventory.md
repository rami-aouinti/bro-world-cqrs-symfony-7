# Local checkout and inventory

## Demo checkout
A signed-in customer can now select a simulated approval or decline directly on the order page. Saved demo cards are optional. The existing order saga and its server-side price checks, stock reservations, compensation and fake payment capture remain unchanged. Stripe/PayPal logos and the sandbox lab are not commercial payment options.

## Seed inventory
After importing and publishing products, run `bash scripts/platform-seed-inventory.sh 100` against the local development gateway. Stop concurrent stock writers and checkout traffic first. The script tops up the projected on-hand count to a minimum; it does not reset reservations. Wait for inventory projections to catch up before rerunning. Failed or ambiguous receives require stock verification. This intentionally does not import supplier stock or alter production inventory.

## Reconciliation
The commerce profile now includes `payment-reconciliation`, running the existing sandbox reconciliation command every 60 seconds. Apply payment migrations before starting the worker. Inspect it using `docker compose --env-file .env.microservices -f compose.microservices.yaml logs --tail=100 payment-reconciliation`.

## Verification checklist
- Import published products, seed stock, then create an order with one product.
- Approve with no saved demo card; verify paid order and stock decrement.
- Create a separate order and decline; verify cancellation and stock release.
- Verify payment outbox, order integration outbox and configured downstream consumers; inspect invoices, notifications and shipping records. No assertion that these downstream systems are running in every compose profile.
- Verify the sandbox reconciliation worker runs after migrations.
- External Stripe/PayPal commercial order integration remains separate and must not use a sandbox lab payment as evidence of a paid order.
