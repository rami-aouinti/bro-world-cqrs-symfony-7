# Catalogue — atelier DDD / CQRS / Event Sourcing

Ce contexte réutilise Broadway, les bus Symfony Messenger, MySQL, RabbitMQ et le consommateur Elasticsearch existant. Les routes restent protégées par JWT. Aucun nouveau conteneur.

## Installation sans supprimer la base

```bash
docker compose -f docker-compose.yml -f etc/dev/docker-compose.yml exec -T php php bin/console doctrine:migrations:migrate -n
docker compose -f docker-compose.yml -f etc/dev/docker-compose.yml exec -T php php bin/console cache:clear
docker compose -f docker-compose.yml -f etc/dev/docker-compose.yml restart workers_events workers_users
```

Ne pas utiliser make db sur des données à conserver (DROP DATABASE). MySQL utilise tmpfs dans le boilerplate.

## Flux

POST /api/catalog/products -> CommandBus -> CreateProductHandler -> Product::create -> ProductCreated -> ProductStore -> Broadway Event Store -> AsyncEventPublisher -> RabbitMQ -> ProductProjector -> catalog_products. Le consommateur partagé indexe également les DomainMessage dans Elasticsearch.

GET /api/catalog/products/{id} -> QueryBus -> GetProductHandler -> ProductReadRepository -> SQL. Une lecture immédiatement après une commande peut retourner 404 : eventual consistency.

## API (Bearer JWT obtenu via le mécanisme User existant)

| Méthode | Route | JSON |
|---|---|---|
| POST | /api/catalog/products | {"name":"Laptop","cents":99900,"currency":"EUR"} |
| PATCH | /api/catalog/products/{id}/price | {"cents":89900,"currency":"EUR"} |
| POST | /api/catalog/products/{id}/publish | aucun |
| POST | /api/catalog/products/{id}/archive | aucun |
| GET | /api/catalog/products/{id} | aucun |
| GET | /api/catalog/products | aucun (100 premiers) |

```bash
curl -i -X POST http://localhost/api/catalog/products -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' -d '{"name":"Laptop","cents":99900,"currency":"EUR"}'
```

Copier l'identifiant retourné dans ID. Observer les logs workers_events, puis lire le produit. Arrêter seulement workers_events, modifier le prix, observer que le read model conserve l'ancien prix, puis redémarrer le worker. RabbitMQ doit conserver le message en attente.

## Tests

```bash
docker compose -f docker-compose.yml -f etc/dev/docker-compose.yml exec -T php php vendor/bin/phpunit tests/App/Catalog/Domain/ProductTest.php
```

## Concepts et limites

- Money utilise des centimes entiers, pas de float. ProductStatus est un enum PHP 8.3.
- L'agrégat reconstruit son état à partir du flux Broadway. Aucun ORM ne persiste Product directement.
- La projection SQL compare le playhead attendu avant modification. Elle ignore les doublons et provoque un retry en cas de trou de séquence.
- Elasticsearch indexe les événements via le consommateur partagé, pas les documents produit.
- Publication asynchrone après terminaison HTTP : ce boilerplate n'offre pas de garantie transactionnelle outbox. Un crash peut perdre une publication. L'outbox, les tests d'intégration et la concurrence restent des exercices à ajouter. Voir [Advanced Event Sourcing](CatalogAdvancedEventSourcing.md) pour les snapshots et le replay.
- L'API est authentifiée mais n'implémente pas encore de permissions catalogue par rôle.
- Ce code doit être validé dans Docker avant utilisation.

[Atelier Advanced Event Sourcing](CatalogAdvancedEventSourcing.md).

[Atelier Reliability : Outbox, Inbox et concurrence](CatalogReliability.md).

[Atelier Advanced DDD](CatalogAdvancedDDD.md).

[Atelier Advanced CQRS](CatalogAdvancedCQRS.md).

[Atelier Inventory](Inventory.md).
