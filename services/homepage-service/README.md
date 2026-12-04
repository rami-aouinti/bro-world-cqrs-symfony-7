# Homepage service
Symfony 7.4 CQRS composition, MySQL draft/published layout and optimistic version checks. Admin routes require ROLE_PLATFORM_ADMIN using existing Keycloak introspection. Public endpoint reads only published content, with default slides until first publication. Catalog/Marketing failures degrade independently.

Set HOMEPAGE_DB_ROOT_PASSWORD, HOMEPAGE_DB_PASSWORD, HOMEPAGE_APP_SECRET in .env.microservices. Build homepage-service, start mysql-homepage, run homepage-migrate, then start homepage-service and reload Kong. Admin > Content & system > Homepage: edit slides and reorder sections, save draft, publish. Image accepts existing catalog media paths.

Run php tests/layout.php in source checkout. Composer dependencies/lock inherited unchanged from platform marketing template for reproducibility. Redis, RabbitMQ consumers/outbox, translated slide fields, scheduling and drag-and-drop still pending. No claim of production validation until build, migration and integration tests pass.
