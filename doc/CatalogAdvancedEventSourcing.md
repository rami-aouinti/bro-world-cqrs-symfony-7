# Advanced Event Sourcing — Catalogue

## Installation

```bash
alias dc='docker compose -f docker-compose.yml -f etc/dev/docker-compose.yml'
dc exec -T php php bin/console doctrine:migrations:migrate -n
dc exec -T php php bin/console cache:clear
dc restart workers_events workers_users
```

Ne pas utiliser make db : la base serait détruite.

## Time travel et replay

```bash
dc exec -T php php bin/console app:catalog:es history "$ID"
dc exec -T php php bin/console app:catalog:es history "$ID" --at=0
```

Le replay charge l'Event Store, applique les événements dans leur ordre et ne publie aucun message. Le playhead commence à 0, distinct de la version du format d'événement.

## Snapshots

```bash
dc exec -T php php bin/console app:catalog:es snapshot "$ID"
dc exec -T php php bin/console app:catalog:es verify "$ID"
dc exec -T php php bin/console app:catalog:es drop-snapshot "$ID"
```

Le snapshot stocke un état JSON et le playhead. Après cinq événements (playhead 4, 9...), ProductStore sauvegarde automatiquement l'état dérivé. Le chargement optimisé hydrate le snapshot puis charge les événements à partir de playhead+1 via Broadway. Broadway 2.5 utilise un compteur interne privé : Product conserve un offset et remappe le playhead des nouveaux DomainMessages. Le test vérifie que le prochain numéro reste correct. Un snapshot illisible est ignoré ; ne jamais éditer manuellement les snapshots, qui ne sont pas la source de vérité. Les snapshots sont optionnels et leur échec d'écriture est journalisé.

## Rebuild projection

En maintenance locale, arrêter Nginx et les deux workers ; ne pas exécuter d'autres commandes d'écriture pendant le rebuild. Le service PHP reste disponible pour la console. L'option --offline est une confirmation, pas un verrou distribué.

```bash
dc stop nginx workers_events workers_users catalog_outbox
dc exec -T php php bin/console app:catalog:es rebuild "$ID" --offline
# Ou reconstruire tout le catalogue :
dc exec -T php php bin/console app:catalog:es rebuild --offline
dc start nginx workers_events workers_users catalog_outbox
```

Le rebuild supprime seulement les lignes concernées de catalog_products et rejoue les événements avec ProductProjector dans une transaction SQL. Aucun événement source supprimé, aucun message republié. Les messages en attente sont ignorés par le projecteur s'ils ont déjà été appliqués. La version d'Elasticsearch n'est pas reconstruite ici.

## Event versioning / Upcasting

v1 historique : {"id":"...","name":"Laptop","cents":100,"currency":"EUR"}.
v2 : {"id":"...","name":"Laptop","schema_version":2,"price":{"cents":100,"currency":"EUR"}}.

ProductCreated et ProductPriceChanged écrivent maintenant v2. Leurs méthodes deserialize appellent ProductPayloadUpcaster qui convertit v1 en mémoire sans UPDATE sur events. Les autres événements restent inchangés. Le transport Messenger utilise ses objets DomainMessage existants ; le changement vise la sérialisation Broadway.

## Tests

```bash
dc exec -T php php vendor/bin/phpunit tests/App/Catalog/Domain
```

Tests de replay, snapshot + tail, prochain playhead, gap et compatibilité v1/v2. Pas de test Docker exécuté par l'auteur du commit ; valider sur l'environnement local.

## Limites

Pas de Transactional Outbox ni de verrou de maintenance distribué. Les snapshots sont un cache de confiance ; pas de checksum ni de vérification systématique avec l'Event Store. Le rebuild complet suppose le stockage UUID binaire de la configuration Broadway actuelle. Les événements utilisateur contenant des hashes restent un problème de sécurité du boilerplate à corriger séparément. 
