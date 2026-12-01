# Bro World – plateforme microservices PHP 8.4

## Statut et périmètre

Les trois microservices sont désormais les seules applications actives dans main. Le monolithe et ses tests restent consultables dans le [commit historique](https://github.com/rami-aouinti/bro-world-cqrs-symfony-7/tree/a0f57769bc0b817474e7f1556e196c38944d4ce6).
Les nouveaux services ont leur propre application Symfony, Docker image, migrations, Event Store et base MySQL.
Catalog et Inventory conservent leurs classes métier, noms d'événements et endpoints.
Le User Service est un nouveau service de profil par identité Keycloak (issuer + subject), et non un deuxième serveur de mots de passe. Il utilise un Aggregate Event Sourced, Command/Query Bus et projection SQL.
Les contrats historiques ProductCreated/ProductArchived et l'upcaster sont conservés dans le package Composer integration-contracts pour que le consommateur Inventory puisse les désérialiser sans charger le domaine Catalog.
Le Core est un vrai Symfony Bundle installé comme package Composer dans les trois applications : bus, configuration de handlers, authentification, correlation ID, erreurs JSON, health checks et factory de migrations. Les repositories, snapshots, outbox et inbox métier restent dans leurs contextes.

## Démarrage local (WSL2)

    git pull --ff-only origin main
    ./scripts/platform-up.sh
    ./scripts/platform-smoke.sh

Le script génère des secrets locaux aléatoires (fichier .env.microservices ignoré), crée les locks Composer sous PHP 8.4 si absents, construit les images et prépare les migrations/bindings RabbitMQ avant d'exposer Kong.
Le projet Compose bro-world-platform reste distinct du projet historique; aucune commande down -v n'est exécutée. Le fichier Compose historique est conservé dans Git, pas dans main. Les bases utilisent des volumes persistants.
Pour éviter une concurrence de ressources WSL2, arrêter temporairement les services applicatifs anciens si nécessaire, sans arrêter leur MySQL tmpfs avant d'avoir effectué un backup.
Le nouveau stack est volontairement vide. Les données historiques ne sont pas automatiquement copiées. Le script ./scripts/platform-backup-legacy.sh effectue une sauvegarde en lecture seule de la base historique, avec permissions locales restrictives. Ne jamais arrêter ou recréer son conteneur MySQL tmpfs avant le backup.
Le stack complet peut dépasser les 4 GiB WSL2 en parallèle du stack historique; viser 6–8 GiB pour le développement local ou démarrer moins de composants après sauvegarde. Les MySQL locaux utilisent des buffers réduits et les builds PHP utilisent deux jobs.

Kong: http://localhost:8100
Keycloak: http://localhost:8081 (admin/password dans .env.microservices).
Les APIs internes ne sont pas publiées sur l'hôte. Les ports locaux sont liés à 127.0.0.1.

## Authentification et sécurité

Le client obtient un access token Keycloak. Kong OSS assure le routage, la limitation IP par instance, la taille maximale des requêtes, le correlation ID et désactive l'Admin API. Il n'effectue pas lui-même l'introspection OIDC; chaque service contrôle le token via le Shared Core. Introspection en ligne auprès du serveur Keycloak, TLS obligatoire en production, issuer, audience, expiration, type Bearer, subject et rôles validés; refus fermé en cas de panne. Client secret distinct par service. Les scopes/permissions sont ici des rôles realm explicites (catalog.read/write, inventory.read/write, users.profile, platform.admin).
Le client platform-cli est réservé à la configuration de développement. En production, utiliser Authorization Code + PKCE pour le client web et des clients machine dédiés à privilèges minimaux. Ne pas importer le realm local en production.
Le realm d'import est initialisé une seule fois; les modifications ultérieures doivent passer par l'administration Keycloak ou une procédure de provisioning versionnée.

## Services et contrats

- User: PUT/GET /api/users/me. Le corps PUT est {"display_name":"..."}.
- Catalog: /api/catalog/products, /page, /search, /{id}, /{id}/price, /details, /publish, /archive. CQRS, snapshots, reindex et replay conservés.
- Inventory: /api/inventory/products/{id}, /receive, /reservations/{reservationId}, /confirm, /release.
- Chaque service: /health/live et /health/ready sur son port interne 8080 (readiness DB).
- RabbitMQ exchange bro_world_events, catalog_projection, inventory_catalog, inventory_events, queues failed séparées. La publication Catalog vers Inventory reste asynchrone; aucune lecture croisée des bases. Initialiser les transports avant toute publication.
- La commande historique inventory:bootstrap qui lisait catalog_products n'est pas distribuée dans Inventory; le bootstrap des données existantes nécessite un import contrôlé.
- Elasticsearch est utilisé uniquement par Catalog. Redis est son cache. L'index et les workers historiques ne sont pas partagés avec le nouveau stack.

## Déploiement Kubernetes

Le chart deployment/helm/bro-world déploie les 3 APIs, 2 workers, 2 outbox relays, Kong DB-less, Keycloak, les Jobs de migration, HPA, PDB, NetworkPolicy d'entrée et ingress TLS optionnel.
Les bases MySQL séparées, RabbitMQ, Redis, Elasticsearch et PostgreSQL Keycloak doivent être provisionnés et sécurisés en amont (services managés ou opérateurs HA avec backups). Le chart ne prétend pas installer une base de production haute disponibilité.
Créer le namespace et les Secrets avant helm install. Les images doivent être construites et publiées avec les composer.lock validés et commités. En CI, les locks absents sont générés pour permettre la première validation; ils doivent être versionnés avant un release.

Secrets app (bro-world-user-env, bro-world-catalog-env, bro-world-inventory-env):
APP_SECRET, DATABASE_HOST, DATABASE_PORT, DATABASE_NAME, DATABASE_USER, DATABASE_PASSWORD,
OIDC_ISSUER, OIDC_AUDIENCE (bro-world-api), OIDC_INTROSPECTION_URL (HTTPS),
OIDC_CLIENT_ID (user-api/catalog-api/inventory-api), OIDC_CLIENT_SECRET,
MESSENGER_TRANSPORT_DSN (catalog/inventory, distinct vhost for environment),
REDIS_DSN and ELASTIC_HOST (catalog).
Le chart impose OIDC_ALLOW_HTTP=0 pour les APIs. Fournir également OIDC_ALLOW_HTTP=0 dans les Secrets pour les processus de migration/worker si nécessaire.

Secret bro-world-keycloak-env:
KC_DB_URL, KC_DB_USERNAME, KC_DB_PASSWORD, KC_HOSTNAME (URL HTTPS publique),
KC_BOOTSTRAP_ADMIN_USERNAME, KC_BOOTSTRAP_ADMIN_PASSWORD,
USER_OIDC_SECRET, CATALOG_OIDC_SECRET, INVENTORY_OIDC_SECRET,
OIDC_REDIRECT_URI, OIDC_WEB_ORIGIN.
Les secrets OIDC des clients Keycloak doivent correspondre à ceux des applications. Ne pas réutiliser les secrets de développement.

    helm lint deployment/helm/bro-world \
      --set services.user.image=registry.example/user:VERSION \
      --set services.catalog.image=registry.example/catalog:VERSION \
      --set services.inventory.image=registry.example/inventory:VERSION
    helm upgrade --install bro-world deployment/helm/bro-world -n bro-world \
      --set services.user.image=registry.example/user:VERSION \
      --set services.catalog.image=registry.example/catalog:VERSION \
      --set services.inventory.image=registry.example/inventory:VERSION \
      --set ingress.enabled=true \
      --set ingress.apiHost=api.example.com \
      --set ingress.authHost=auth.example.com \
      --set ingress.tlsSecret=platform-tls \
      --wait --timeout 15m

Prérequis: registre accessible, secrets, bases créées, ingress controller, certificat TLS, CNI qui applique les NetworkPolicies et metrics-server pour HPA. Les migrations sont des hooks pre-install/pre-upgrade; ne faire que des migrations rétrocompatibles pendant les mises à jour roulantes. Ne pas utiliser les versions d'images de référence sans revue de sécurité; Elasticsearch 7.x est une dépendance historique à moderniser. Les relays/projections restent à un replica jusqu'à validation d'ordre/concurrence multi-worker. Les limites Kong sont locales à chaque replica. Prévoir Redis/limiteur distribué si quota global requis.
L'image et le chart n'ont pas encore été exécutés contre un vrai cluster; aucune déclaration de production validée. Pour un quota IP correct derrière un ingress, configurer uniquement les CIDR des proxies approuvés dans Kong. Le workflow platform-release.yml exige les trois locks versionnés, exécute l'audit et le smoke avant publication GHCR; il ne déploie pas vers un cluster non fourni.

## Migration de l'existant (cutover séparé)

1. Sauvegarder la base api actuelle et l'Event Store (attention au tmpfs historique); exporter et chiffrer les sauvegardes contenant des credentials historiques.
2. En maintenance, arrêter les écritures et laisser les outbox/queues se vider; sauvegarder un point de reprise.
3. Migrer les lignes events par type App.Catalog.Domain.Event.* / App.Inventory.Domain.Event.* en conservant uuid, playhead, metadata, payload et recorded_on. Migrer également les projections, outbox/inbox, snapshots après validation. Ne jamais copier tous les événements User/credentials vers Catalog ou Inventory.
4. Reconstruire/verifier projections et index Catalog, réconcilier les stocks déjà ouverts; ne pas republier aveuglément tous les événements.
5. Pour User, provisionner des comptes Keycloak et un mapping explicite des identités historiques vers issuer+subject. Ne pas copier les anciens mots de passe/événements de connexion dans le service de profils. Planifier la réinitialisation de mot de passe si nécessaire.
6. Comparer les compteurs, streams et état métier, vérifier les tokens et permissions, puis effectuer le switch de routage. Garder la sauvegarde et une procédure de rollback.

Aucun cutover, import des données existantes ou déploiement réel n'est déclenché par ce commit.

## À renforcer

- Auth JWT/JWKS locale avec rotation et cache, ou plugin OIDC Gateway approprié si validation au gateway requise.
- Contrats d'intégration découplés du format natif Broadway/PHP (sérialisation JSON, version et migrations compatibles).
- User outbox si publication fiable d'événements de profil requise.
- Replay/dedup/retry failure tests, data migration réelle, load test et chaos tests.
- OpenTelemetry, métriques Prometheus, alertes outbox/DLQ, dashboards, TLS AMQP/Redis et stratégie de secrets/backup.
- Locks Composer versionnés, SBOM, scan images et vérification sur un cluster avant approbation production (l'audit Composer et le workflow GHCR sont prévus dans platform-release.yml).

## Outils locaux : Adminer et Swagger UI

Démarrage à la demande (aucune reconstruction des APIs, aucune migration) :

    docker compose --env-file .env.microservices -f compose.microservices.yaml --profile tools up -d --no-deps adminer swagger-ui

Adminer : http://localhost:8082
Swagger UI : http://localhost:8083 (sélecteur User, Catalog, Inventory).
Les deux outils sont uniquement liés à 127.0.0.1 et exclus du chart de production.
Adminer utilise les utilisateurs applicatifs existants (ils peuvent modifier les données ; préférer la consultation).

| Système Adminer | Serveur | Utilisateur | Base | Variable du mot de passe |
|---|---|---|---|---|
| MySQL | mysql-user | user_app | user_db | USER_DB_PASSWORD |
| MySQL | mysql-catalog | catalog_app | catalog_db | CATALOG_DB_PASSWORD |
| MySQL | mysql-inventory | inventory_app | inventory_db | INVENTORY_DB_PASSWORD |
| PostgreSQL | keycloak-db | keycloak | keycloak | KEYCLOAK_DB_PASSWORD |

Les mots de passe sont dans .env.microservices ; ne pas les publier. Les ports MySQL/Postgres ne sont pas exposés.
Pour Swagger, exécuter ./scripts/platform-token.sh et copier le token dans Authorize (sans préfixe Bearer).
Le token expire après 300 secondes. Ne pas partager le token ou le secret du client CLI.
Le serveur relatif par défaut utilise un proxy same-origin vers Kong, évitant les problèmes CORS et conservant la sécurité des APIs.
Les 16 opérations métier sont décrites dans trois contrats OpenAPI 3.0.3 maintenus manuellement (pas de génération automatique depuis les contrôleurs). Les health checks internes ne sont pas exposés par Kong et ne sont donc pas inclus.
Les projections Catalog/Inventory sont asynchrones ; une lecture immédiate après une commande peut renvoyer 404 ou un état antérieur.

## Frontends React

- Shop public : http://localhost:5173/ ; uniquement les produits publiés, recherche et détail.
- Admin : http://localhost:5173/admin/ ; application React séparée, proxifiée par le Shop pour réutiliser le client Keycloak platform-web existant (Authorization Code + PKCE).
- API calls same-origin via Kong; aucun secret client ni token machine dans le navigateur.
- Dans Keycloak (http://localhost:8081), realm bro-world, créer un utilisateur humain, définir son mot de passe, lui attribuer le rôle realm platform.admin. Ne pas utiliser le compte service platform-cli dans le navigateur.
- Produits : brouillon, détails, prix, publication, archivage ; inventaire : réception, réservation, confirmation, libération.
- Utilisateurs : liste paginée des profils existants, gestion des identités dans la console Keycloak (pas de CRUD d'identité dans React).
- Fournisseurs : annuaire CRUD simple dans Catalog (table catalog_suppliers), réservé au rôle platform.admin. Pas encore de lien produit-fournisseur, workflow achats, ni Event Sourcing fournisseurs.
- Public API : GET /api/catalog/public/products et /{id}; seules les projections publiées sont retournées, aucun stock interne ni données personnelles.
- Pas de paiement, panier, commande, stockage d'images ni catalogue de catégories dans cette première version.
- Démarrage après git pull :
    
    docker compose --env-file .env.microservices -f compose.microservices.yaml build catalog-service user-service shop admin
    docker compose --env-file .env.microservices -f compose.microservices.yaml run --rm --no-deps catalog-migrate
    docker compose --env-file .env.microservices -f compose.microservices.yaml up -d --no-deps catalog-service user-service catalog-worker catalog-outbox admin shop

- Le chart Helm ne déploie pas encore les frontends. Les fichiers OpenAPI existants doivent être complétés pour les nouvelles routes. Les dépendances npm sont épinglées au niveau direct, générer et versionner package-lock.json avant publication.

## Feed Import Service — DummyJSON

Job indépendant PHP 8.4 CLI, déclenché à la demande (profil Compose feed). Il récupère https://dummyjson.com/products?limit=0, conserve chaque payload JSON complet et l'historique des exécutions dans son propre SQLite persistant, puis transmet chaque produit via Kong avec un token machine. La version locale réutilise platform-cli ; un client à privilèges minimaux est nécessaire pour la production.

Catalog reçoit PUT /api/catalog/feeds/dummyjson/{externalId} (catalog.write), attribue un UUID déterministe et stocke les données brutes dans catalog_feed_products. L'identité externe unique, la transaction et le hash évitent les doublons lors des réimports. Les créations utilisent ProductCreated, ProductDetailsChanged et ProductPublished avec le repository Event Sourcing/outbox existant. Les modifications de prix/détails sont appliquées aux produits non archivés ; le titre original de l'aggregate reste immuable, et le payload brut conserve le nouveau titre. Les produits archivés ne sont pas republiés. Les métadonnées enrichies sont stockées séparément des événements, elles ne sont pas reconstruites par replay. Aucun import de stock réel : le stock DummyJSON est informatif, Inventory conserve son propre état. La devise USD est une convention de démonstration, car la source ne fournit pas de devise.

    docker compose --env-file .env.microservices -f compose.microservices.yaml --profile feed build catalog-service shop feed-import-service
    docker compose --env-file .env.microservices -f compose.microservices.yaml run --rm --no-deps catalog-migrate
    docker compose --env-file .env.microservices -f compose.microservices.yaml up -d --no-deps catalog-service catalog-worker catalog-outbox shop
    ./scripts/platform-import-dummyjson.sh

Attendre la convergence des projections et ouvrir http://localhost:5173/. Les GET /api/catalog/public/products et /api/catalog/public/products/{id} sont anonymes, seuls les produits publiés sont visibles. Les emails des avis restent dans le payload privé, jamais dans l'API publique. Les opérations d'écriture restent protégées. Les images sont chargées depuis cdn.dummyjson.com ; elles ne sont pas téléchargées localement. Un réimport ne supprime pas les produits absents du feed. Le job ne possède pas encore d'API de contrôle, scheduler, RabbitMQ pour le transport du feed, ni chart Helm.

## Commerce — panier, commandes et paiement de démonstration

Démarrage backend : `./scripts/platform-commerce-up.sh`. Après une modification frontend : `docker compose --env-file .env.microservices -f compose.microservices.yaml build shop admin` puis `docker compose --env-file .env.microservices -f compose.microservices.yaml up -d --no-deps shop admin`. Recréer Swagger avec le profil tools pour charger les nouveaux contrats.

- Shop public : /, /products/:id et /cart. Le panier conserve les quantités localement et refuse les devises mixtes, maximum 10 produits distincts et 99 unités par produit.
- Checkout /checkout, historique /orders et paiement /orders/:id : connexion Keycloak platform-web avec PKCE. L'adresse est stockée temporairement dans sessionStorage uniquement pendant la reprise de la création ; le token n'est pas persisté par le code React.
- L'UUID de commande est stable pendant les retries. L'utilisateur doit valider le prix serveur avant de simuler le paiement. Le choix de paiement est conservé côté serveur et repris par l'interface. Le paiement interne n'est pas routé publiquement par Kong.
- Avant de commander, utiliser Admin > Inventaire > Réceptionner pour ajouter du stock physique de démonstration. Les quantités fictives du feed ne sont pas importées dans Inventory. Le paiement peut être accepté ou refusé ; aucun numéro de carte et aucun débit réel.
- Admin > Commandes / Paiements : listes des 100 dernières opérations. Swagger : Order Service et Payment Service. L'identité du propriétaire est vérifiée côté serveur.
- Order et Payment ont des bases MySQL distinctes. Saga synchrone avec étapes persistées, reprise manuelle de la même commande. Pas de réconciliation automatique des réservations abandonnées, pas de capture PSP, pas de remboursements, pas de calcul fiscal ni de livraison réelle. Ne pas utiliser en production. Pas de Helm commerce ni de workflow CI commerce dédié pour le moment.

## Catalog taxonomy — Categories & Brands

Migration Version20261201080000 creates category/brand tables, product relations and append-only taxonomy audit events. Existing DummyJSON records are backfilled once; new imports create relations on first ingestion. Reimports preserve administrator assignments. Categories have a parent, position and cycle detection; brands and categories have unique slugs, descriptions, HTTPS image URLs and active flags. Deactivation is non-destructive; it does not unpublish products or cascade to children. Public filters use exact category and brand slugs, not recursive descendants. The category tree is represented by parent IDs. The taxonomy audit is not a replayable Broadway event store, and taxonomy events are not published to RabbitMQ. Existing Product Event Sourcing remains unchanged.

Admin routes: /admin/categories, /admin/brands, product detail taxonomy assignments. APIs: GET/POST /api/catalog/taxonomy/categories and /brands, PUT /api/catalog/taxonomy/categories/{id} and /brands/{id}, GET/PUT /api/catalog/taxonomy/products/{id} (platform.admin). Public GET /api/catalog/public/categories and /brands, products?category=slug&brand=slug. No physical deletion; use active=false.

Upgrade: build catalog-service shop admin, execute catalog-migrate, recreate catalog-service catalog-worker catalog-outbox shop admin. No reimport required. Verify migration and browser before further changes.

## Product attributes and variants

Migration Version20261201090000 adds attribute groups, definitions, options, product assignments and variant relationships. Admin /attributes creates definitions; product details assign one option per attribute or generate up to 30 combinations per batch. The frontend submits independent requests sequentially, retains unsubmitted rows after a failure, and skips existing combinations on regeneration. This is not an atomic bulk creation endpoint. Each variant is a separate draft Product aggregate with its own event stream and transactional outbox, using the parent's currency and initial taxonomy. Publish using existing product controls after projection catches up; receive stock for the variant UUID in Inventory. The parent remains sellable. Variant combinations are immutable, and definition editing/deletion is not yet implemented. SKU uniqueness across all existing products is not yet guaranteed, especially for concurrent normal product updates; the variant registry enforces uniqueness at creation. Image URLs are HTTPS metadata, but the existing shop image allowlist currently permits cdn.dummyjson.com only. No new Saga or Payment changes.

Upgrade: build catalog-service, shop and admin; run catalog-migrate; recreate catalog-service, catalog-worker, catalog-outbox, shop and admin. Swagger Catalog Service documents definition and variant endpoints. Validate creation, projection, publication, receiving stock and checkout in Docker.

## Enriched product content and supplier offers

Migration Version20261201100000 adds catalog_product_content, catalog_product_suppliers and catalog_content_history. Admin product details manage SEO, translations (fr/de/en), approved CDN gallery URLs, related products (accessory/cross-sell/up-sell) and supplier-specific purchase price, SKU, currency and lead time. Supplier deletion is blocked while offers exist. Content updates preserve the last 50 versions in the Admin view; the audit table retains all versions. Shop displays localized product content, related published products and client-side metadata. This is not server-rendered SEO or S3 upload. Supplier purchase prices never enter the public API or checkout. No pricing promotion, verified reviews, bundle, or Elasticsearch upgrade is included in this increment.

Upgrade with the usual catalog-service/shop/admin build, catalog-migrate, and container recreation. APIs: GET/PUT /api/catalog/content/{id}, GET /history, GET /suppliers and PUT/DELETE /suppliers/{supplier} beneath the content path (administrator only).

## Scheduled product promotions

Migration Version20261201110000 creates catalog_promotions. Administrator product detail allows fixed-cent or integer percentage discounts, UTC start (inclusive) and end (exclusive), and activation. Highest discount wins; no stacking. Catalog public product responses return effective cents, base_cents and promotion metadata, including related products and variants. Order Service already retrieves the public product price at order creation and snapshots it; existing orders retain their recorded amounts. No checkout or Saga change needed. Cart estimates can be stale until order creation. Imported DummyJSON discountPercentage remains source information only. No coupon, tier pricing, pricing by customer group, promotion history, or checkout price expiration in this increment. Admin pricing uses the base product price. APIs GET/POST /api/catalog/pricing/{id}/promotions, PUT /api/catalog/pricing/{id}/promotions/{promotion}. Build catalog-service/shop/admin, migrate and recreate before testing.

## Customer reviews and moderation

Migration Version20261201120000 adds catalog_reviews and catalog_review_audit. One review per issuer/subject/product; public display name is supplied by the author. All submissions and edits go to pending; administrators approve/reject with an updated_at concurrency check. Authors can withdraw. Only approved reviews of published products are exposed in GET /api/catalog/public/reviews/{id}, with average and pagination. Shop product page displays these separately from imported DummyJSON demo reviews. Shop review route reuses Keycloak session and Admin /reviews provides moderation. Authenticated account does not imply verified purchase: no Order Service check, purchase badge or product-card rating replacement yet. No email/subject exposed. Audit records actions, not old comment versions. Build catalog-service/shop/admin, run catalog-migrate, recreate containers, refresh Swagger. Validate customer submission, approval, public display, edit and withdrawal locally.

## S3-compatible product media

Run `bash scripts/platform-media-up.sh` to generate local credentials without overwriting existing values, start the optional MinIO media profile, build and migrate. MinIO ports are not published; catalog-media bucket is private and initialized on first upload. Catalog uses libcurl AWS Signature V4 (no additional Composer dependency). Image bytes are validated and stored in object storage; MySQL holds metadata and pending/ready/deleting state. Max 750000 bytes (base64 JSON stays below nginx default 1 MiB and Kong 2 MB), 20 files, JPEG/PNG/WebP, 4096px and 12MP. Admin product gallery uploads, updates ordering/alt text and deletes; images of unpublished products are not accessible via the public URL. Admin preview API requires bearer auth; current UI only previews publicly available images. Ready media precedes CDN images in product responses. Delete retries handle pending/deleting records; automated reconciliation, malware scanning, re-encoding/EXIF stripping, CDN/presigned uploads, least-privilege S3 credentials, production Helm, and full AWS deployment are not implemented. Local root credentials are generated for MinIO only and never sent to the browser. Do not delete media-data volume. Verify uploads and deletion locally; no runtime validation performed in remote authoring.

### Local storage provider update

The media profile now uses the official RustFS image (`rustfs/rustfs:latest`, configurable via CATALOG_RUSTFS_IMAGE) rather than the unavailable MinIO images. This floating tag is for local development; pin a tested digest for reproducibility. Existing S3 credentials are reused, and the private endpoint is http://rustfs:9000. RustFS uses a new named volume rustfs-media-data; the previous media-data volume is preserved, not migrated. This switch assumes no successful prior MinIO upload; existing object data, if any, requires migration before switching. Run bash scripts/platform-media-up.sh, then dc --profile media ps rustfs. No host ports are exposed. S3 integration still needs a local upload test.

## Product bundles

Migration Version20261201140000 adds catalog_bundle_components. Create a normal product with a commercial pack price and configure its components in Admin product details before publication. A bundle has 2-10 distinct published, same-currency, non-bundle components, quantities 1-10. Empty components clears the bundle. A global configuration lock prevents nested definitions. Public product detail includes bundle.components and configuration_available (publication/currency check, not real-time stock). Order creation snapshots component quantities and commercial price, expands and aggregates physical stock reservations, including separately purchased components. Existing order_steps persist the expanded quantities and are reused by checkout retries/compensation. No Payment/Inventory schema change; existing orders retain their prior snapshot. Build catalog-service and order-service before exposing bundles; migrate catalog, recreate both APIs/workers and Kong, rebuild shop/admin. Never sell bundles through an older Order image. Stock is authoritatively checked at reservation; real-time computed available bundle quantity is not yet exposed. No nested packs, automatic repricing, bundle ES classification, or ES replay of bundle metadata. Test with two published same-currency components and sufficient Inventory stock, create bundle in Admin, checkout a pack plus one standalone component, inspect order_steps and payment total. Runtime validation pending.

## Advanced pricing

Catalog migration Version20261201150000 adds quantity tiers; Order migration of the same version adds coupons and claims. Admin product details configure decreasing unit prices; Admin /coupons configures order-level coupons. Checkout accepts optional coupon string, snapshots the best unit price between tier and promotion, and claims a coupon atomically in the order creation transaction using a coupon row lock. Coupons apply only to eligible full-price lines; fixed/percent reductions leave at least one cent of eligible subtotal. Global and per-user limits count claims, including pending orders. Declined/stock-conflict checkout releases the claim in the cancellation transaction. Paid orders retain claims. Existing no-coupon request hashes remain compatible. Abandoned orders retain claims until cancellation; expiry/reconciliation, category eligibility and immutable coupon configuration audit are not implemented. Coupon claims are not a complete audit history. Rebuild catalog/order/shop/admin, migrate both databases, recreate services and Kong. Runtime tests pending.

## Event-sourced product lifecycle

Admin GET/POST /api/catalog/lifecycle/{id} reads authoritative event history and applies submit/approve/reject/publish/suspend/resume/revise with expected playhead and mandatory reason. ProductLifecycleChanged stores previous/new status, actor hash and reason; inbox/projector advance SQL status/version and Elasticsearch consumer indexes the projection. Existing product streams and snapshots remain readable; status column already supports new values. Manual HTTP publish is deprecated and returns 409; use workflow. Internal DummyJSON first import retains automatic publication for compatibility. Archive remains existing terminal action/event, without the new reason/actor fields. Review and approved states prevent core price/details editing; ancillary metadata and already-published edits are not locked. Same admin may submit and approve (no four-eyes enforcement). Public visibility follows asynchronous SQL projection; suspension is not an immediate global order revocation, and existing order snapshots remain payable. No migration needed. Deploy catalog API and workers together before transitions; rebuild shop only if needed, admin and Swagger. Domain tests added, runtime execution pending.

## Advanced SEO

Catalog generates deterministic canonical paths /products/{uuid}/{slug}, with slug transliteration and fallback. UUID remains the stable identity; old UUID-only URLs and stale slugs are normalized by React (client-side, not HTTP 301). Public sitemap/robots endpoints are proxied by shop Nginx at /sitemap.xml and /robots.txt. Set SHOP_PUBLIC_ORIGIN in .env.microservices to the real public HTTPS origin before production deployment; local default http://localhost:5173. Sitemap includes published SQL products only, up to 49,999 plus homepage (no index pagination yet). Product detail renders canonical link, meta description, Open Graph, Twitter card and Product/Offer JSON-LD in browser; does not assert availability or demo ratings. Translation selection changes displayed content and metadata but does not implement separate language URLs/hreflang. SPA metadata is not server-rendered, so crawlers without JavaScript and social previews may not see it. No guaranteed indexing; SSR/prerendering is a separate task. No database migration. Rebuild catalog/shop and recreate catalog API/workers/shop and Kong. Verify curl -fsS http://localhost:5173/sitemap.xml and /robots.txt, then open a product and inspect rendered document head. Runtime validation pending.

## Advanced Elasticsearch search

Public suggestions GET /api/catalog/public/suggestions?q=iph returns at most 8 products, with bounded prefix/fuzzy queries and SQL visibility verification; MySQL prefix fallback. Shop debounces suggestions by 350ms and offers currency, base-price ranges, sort, attribute and taxonomy filters. Public search rejects timed-out/partial ES responses and falls back to SQL; boosts exact phrase/name/SKU, caps fuzzy expansion and escapes literal SQL wildcard characters. List skips unnecessary related-product lookup. Existing index mapping unchanged: no destructive reindex or migration required. Candidate cap 1000 still limits fuzzy recall; price filters and sort use base cents, not effective promotion price. Synonym dictionary, search analytics, bulk projection enrichment and measured performance validation remain pending. Rebuild catalog/shop, lint security YAML and container before restart, recreate catalog workers and Kong. Runtime tests pending.

## Advanced media optimization

Catalog migration Version20261201160000 adds processing status, attempts and derivative metadata. Run scripts/platform-media-up.sh with existing .env.microservices; it builds Catalog with GD, migrates, builds React, recreates Catalog workers and Kong. The profile media includes catalog-media-worker; SQL-backed jobs survive restarts, with up to 3 attempts and manual retry. Derivatives use WebP quality 82, maximum long edges 150/600/1200, no upscaling. Original files are retained unchanged, including EXIF; derivatives are re-encoded. EXIF orientation is not corrected. Public media size query falls back to original if derivative not ready. Product response contains responsive_images metadata; Shop uses width-based srcset. Admin media list includes processing status/variants; GET /api/catalog/media/stats reports counts and bytes. For incomplete uploads/deletions older than 24h, app:catalog:media:cleanup is dry-run by default; --apply deletes only eligible records and their deterministic object keys, under a per-product lock. This does not enumerate the S3 bucket or remove untracked objects; schedule separately if desired. No automatic global orphan sweep, no Prometheus export yet. Runtime Docker/GD and integration validation pending. Unit tests cover derivative dimensions, WebP output and invalid image rejection.

## Catalog QA and operational validation

Run bash scripts/catalog-qa.sh for Composer validation, PHP/YAML lint, PHPUnit and PHPStan level 0. Start the platform and media profile; run catalog-public-smoke.sh and catalog-security-smoke.sh. Run catalog-lifecycle-smoke.sh with a short-lived CATALOG_ADMIN_TOKEN on a test environment (creates a fixture, archives it on exit; does not delete the event history). CI runs public/security and cross-service smoke plus Chromium browser smoke. Browser detail assertions require at least one published product; empty catalogs skip detail. Install playwright@1.51.1 and Chromium for local browser testing. k6 run scripts/catalog-load.js measures objectives, not measured production guarantees. Public list uses eight enrichment queries for a bounded page plus six listing/facet queries; tests assert the enrichment count. Redis caches only ES candidate IDs for 15 seconds; SQL still supplies live projected status, base price, promotions and metadata. No response cache or checkout price cache. Existing detail version cache is retained. Start monitoring via scripts/catalog-monitoring-up.sh; internal metrics do not traverse Kong. Grafana dashboard tracks outbox and media gauges. Runtime validation, HTTP latency histograms, broader commerce/media integration, branch protection and production tuning remain pending. No new DB migration for these QA changes.

## Blog / CMS service

Run `bash scripts/platform-blog-up.sh` against the existing running platform. It generates Blog DB/app secrets, builds Symfony and React, migrates MySQL, starts the Blog profile and recreates Kong/shop/admin. Admin /admin/blog manages pages (company/service/legal, slug/title/plain-text description, position, draft/published, optimistic version) and footer contacts, social URLs, author text, payment and carrier display labels. Public /pages/:slug and footer render published pages only. Photo is the repository's frontends/shop/autor.jpg. No fake contact details, live payment or shipping integrations. Existing user-api confidential client reused for token introspection in local MVP; dedicated blog-api client recommended before production. Blog database isolated; no need to change existing volumes. Legal pages seeded as drafts. No HTML editor, rich media, custom categories, revision history or scheduled publication yet. Docker/runtime validation pending.
