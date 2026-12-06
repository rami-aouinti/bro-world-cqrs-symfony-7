# Pricing event pipeline

PromotionCreated and PromotionUpdated are appended in the same SQL transaction as the rule and audit. EffectivePriceObserved is appended atomically with change-only price observations, including observed winning-rule changes. The observer polls published products every 60 seconds; this is not an exact transition scheduler and can miss brief offers.

A dedicated pricing outbox relays to the existing bro_world_events exchange, routing key catalog.pricing.changed, with broker confirmation. The catalog_pricing queue uses Messenger retries and the existing failure transport. The consumer deduplicates event IDs and invalidates listing/candidate caches. Cache invalidation is best effort with existing TTL fallback.

Elasticsearch remains the base-price index. Public search hydrates current effective prices from MySQL, so no pricing event can overwrite a newer aggregate document. An effective-price ES projection is not implemented.

Deploy only after both pricing migrations and messenger:setup-transports. Start catalog-pricing-worker, catalog-pricing-outbox and catalog-pricing-observer. Validate production compose overrides and resource limits before enabling the new workers. No deployment or integration tests have been run.
