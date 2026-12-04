# Homepage service — initial read-only composition slice

GET /api/homepage/public via Kong returns slides, catalog products (up to 10), active campaigns and a degraded flag. No customer data is cached or exposed. Catalog and Marketing remain authoritative. Failed upstream requests degrade independently. GET /health is liveness.

Run the standalone test: php tests/homepage.php.

This first slice is deliberately stateless, with deployment-configured slides and PHP's development HTTP server for local/demo usage only. Production HTTP runtime, Symfony CQRS persistence, admin publishing, Keycloak authorization, Redis, event consumers, purchase-based personalization and reporting-backed best sellers are follow-up work. No fabricated ranking or discount data is returned.
