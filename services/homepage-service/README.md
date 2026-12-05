# Homepage service
Symfony 7.4 CQRS composition, MySQL draft/published layout and optimistic version checks. Admin routes require ROLE_PLATFORM_ADMIN using existing Keycloak introspection. Public endpoint reads only published content, with default slides until first publication. Catalog/Marketing failures degrade independently.

Set HOMEPAGE_DB_ROOT_PASSWORD, HOMEPAGE_DB_PASSWORD, HOMEPAGE_APP_SECRET in .env.microservices. Build homepage-service, start mysql-homepage, run homepage-migrate, then start homepage-service and reload Kong. Admin > Content & system > Homepage: edit slides and reorder sections, save draft, publish. Image accepts existing catalog media paths.

Run php tests/layout.php in source checkout. Composer dependencies/lock inherited unchanged from platform marketing template for reproducibility. Redis, RabbitMQ consumers/outbox, translated slide fields, scheduling and drag-and-drop still pending. No claim of production validation until build, migration and integration tests pass.

## Public cache and publication events
Catalog and Marketing successful reads are cached for 30 seconds in Redis (no personal data). Redis failure falls back to upstream. Publishing writes a RecordChanged event to enterprise_outbox in the same MySQL transaction as the layout update. The homepage-outbox worker relays events using the shared confirmed RabbitMQ publisher; delivery is at least once. Start the worker after migrations. Routing key: enterprise.homepage.record_changed.v1. Incoming consumers remain follow-up work. Layout reads are deliberately uncached for immediate publication visibility.

## Scheduled and localized slides
Optional active, starts_at and ends_at fields use UTC timestamps; start inclusive and end exclusive. Public reads filter published slides without a scheduler. Optional mobile_image uses the same catalog media allowlist. Translations support en/fr/de/ar title, subtitle and CTA with fallback. Existing JSON layouts remain compatible; no migration is required. Run php tests/scheduled-slides.php in source checkout. The shop refreshes homepage data every 15 seconds while visible.

## Business sections
Enable New arrivals in the draft and publish. Catalog ranks published products by their earliest retained outbox event (creation proxy; products without retained events are omitted). Marketing accepts optional description, internal catalog target and public catalog media URL on campaign creation; active public campaigns expose only display fields. Existing records remain compatible. No schema migration in this lot.

## Banner image imports

The Homepage Admin supports desktop and mobile file uploads through `POST /api/catalog/media/banners` (platform admin only). Catalog stores the original in the existing S3 bucket under `banners/`, with independent metadata; no product association is needed. JPEG/PNG/WebP, 750000 bytes, maximum 4096 pixels per side and 12 megapixels. Uploaded URLs use the existing public media route and are public as soon as uploaded; use only public marketing assets. Removing a URL from a draft does not delete the object because another layout may still reference it. Automatic orphan cleanup and a global asset library are not included. Run the Catalog migration before deploying the new Admin.

## Banner media library

`GET /api/catalog/media/banners?page=1&limit=24` lists ready banner assets for platform administrators, newest first. The Homepage Builder can reuse an existing banner on desktop or mobile. Source images up to 20 MiB may be prepared locally with optional 16:9 or 4:5 crop, zoom and position; the existing 750000 byte server cap remains authoritative. Upload uses XHR byte progress for the JSON request; after 100% the UI waits for server validation and storage. Local image preparation remains indeterminate. Assets remain public on upload. Do not delete ready assets without authoritative cross-service reference tracking (drafts, published layouts and campaigns). No automatic deletion is enabled.
