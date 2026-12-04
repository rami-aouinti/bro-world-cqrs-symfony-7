# Gross-inclusive invoice rounding

The checkout preserves the charged gross total. Each allocated gross line uses half-up VAT on gross × rate / (10000 + rate), with net as the residual. Where legacy net-based rounding cannot represent the amount, the snapshot includes an explicit line `gross_minor`. Billing validates both amounts against the shared formula and validates the expected invoice total. Existing net-only snapshots remain valid and retain their normalized fingerprint. Example: 1193 gross at 1900 basis points = 1003 net + 190 tax.

Deploy the updated shared bundle to Billing (including invoice consumer) before Order; older consumers cannot handle the new rounding cases. No migration is required. This is the existing single-country demonstration tax policy, not a general tax compliance engine.
