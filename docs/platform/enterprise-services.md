# Enterprise bounded contexts

Ten optional service foundations. Start individually because each adds a MySQL instance and PHP container. The existing platform remains unchanged when profiles are disabled.

- billing: `bash scripts/platform-billing-up.sh`; [README](../../services/billing-service/README.md)
- reporting: `bash scripts/platform-reporting-up.sh`; [README](../../services/reporting-service/README.md)
- returns: `bash scripts/platform-returns-up.sh`; [README](../../services/returns-service/README.md)
- marketing: `bash scripts/platform-marketing-up.sh`; [README](../../services/marketing-service/README.md)
- cart: `bash scripts/platform-cart-up.sh`; [README](../../services/cart-service/README.md)
- support: `bash scripts/platform-support-up.sh`; [README](../../services/support-service/README.md)
- loyalty: `bash scripts/platform-loyalty-up.sh`; [README](../../services/loyalty-service/README.md)
- recommendation: `bash scripts/platform-recommendation-up.sh`; [README](../../services/recommendation-service/README.md)
- fraud: `bash scripts/platform-fraud-up.sh`; [README](../../services/fraud-service/README.md)
- procurement: `bash scripts/platform-procurement-up.sh`; [README](../../services/procurement-service/README.md)

All expose internal /health/live and /health/ready and authenticated GET/PUT /api/{service}/admin/probes/{uuid} through Kong. The technical aggregate is not a business domain model. No cross-service integrations or actual business operations are enabled yet.

Run `bash scripts/enterprise-service-qa.sh billing` and `bash scripts/enterprise-service-smoke.sh billing` (requires ENTERPRISE_ADMIN_TOKEN) for each started service. Swagger UI includes the technical contracts after recreation. Readiness checks database connectivity. Runtime tests have not yet been executed. Use independent profiles and stop unused services without deleting their volumes.
