# Advanced DDD — Catalogue

## Installation

Arrêter nginx, workers_events, workers_users et catalog_outbox s'il existe avant git pull et migration. Ne pas arrêter MySQL (tmpfs).
```bash
dc exec -T php php bin/console doctrine:migrations:migrate -n
dc exec -T php php bin/console cache:clear
dc exec -T php php bin/console lint:container
dc exec -T php php vendor/bin/phpunit tests/App/Catalog/Domain
dc start nginx workers_events workers_users
dc up -d --no-deps catalog_outbox
```

## Exercice

POST /api/catalog/products avec name, cents, currency crée un nouveau produit (draft). POST /api/catalog/products/{id}/publish retourne 409 si les détails manquent. PATCH /api/catalog/products/{id}/details avec {"sku":"LAP-001","description":"Ordinateur portable"} produit ProductDetailsChanged. POST publish réussit ensuite. GET après consommation retourne sku et description.

Les nouveaux produits API nécessitent les détails ; les anciens événements/snapshots restent compatibles via legacy=true. Product::create conserve ce défaut pour les appels historiques directs. SKU est normalisé et validé, mais son unicité globale n'est pas garantie. ProductDescription limite les données à 4000 octets. PublishableProduct encapsule la règle de publication. Les événements historiques ne sont pas revalidés lors du replay.

Snapshot v2 inclut sku, description, legacy. Les snapshots v1 restent lisibles. ProductDetailsChanged traverse Outbox, RabbitMQ, Inbox et ProductProjector. Le rebuild existant applique ce même événement.

Les nouveaux documents Elasticsearch ont un ID déterministe ; les anciens documents aléatoires ne sont pas dédupliqués. Les réponses d'erreur catalogue sans corps JSON utilisent maintenant le mapping HTTP existant.

## Limites

Pas de contrainte d'unicité SKU entre agrégats, pas encore de variantes, catégories, domain services complexes ni ACL. Pas de tests Docker exécutés par l'auteur. Vérifier également l'Outbox et les tests de panne de la phase précédente avant de considérer la fiabilité validée.
