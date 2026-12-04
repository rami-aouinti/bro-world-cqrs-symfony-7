# Enterprise business foundations

Admin-only APIs, deterministic client-supplied UUIDs, validated creation, paginated reads and optimistic versioned transitions. Existing probes remain intact. Each service writes its state and append-only audit events in the same DB transaction. This is CQRS with transactional audit history, not full Event Sourcing; no asynchronous cross-service effects are implied.

| Service | Resource | Initial status | Fields |
|---|---|---|---|
| cart | /api/cart/admin/carts | open | customer_id, items |
| marketing | /api/marketing/admin/campaigns | draft | name, discount_basis_points |
| procurement | /api/procurement/admin/purchase-orders | draft | supplier_id, currency, items |
| loyalty | /api/loyalty/admin/rewards | available | customer_id, points, name |
| support | /api/support/admin/tickets | open | customer_id, subject, priority |
| fraud | /api/fraud/admin/assessments | pending | order_id, score, reason |
| recommendation | /api/recommendation/admin/associations | draft | product_id, related_product_id, score |

GET collection (?page=1), GET /{id}, PUT /{id} with JSON fields, PATCH /{id}/status with {"version":1,"status":"..."}. Creation retries preserve the original record. UUID references are syntactically validated, not remotely resolved. No customer-facing routes, stock changes, coupon application, loyalty ledger, automated risk decisions, or frontend integration yet. Deploy each service separately: build, run its migrate service, recreate the API. Test on a demo system before production use.
