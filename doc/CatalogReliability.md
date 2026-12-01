# Reliability — catalogue
## Installation
```bash
git pull origin main
alias dc='docker compose -f docker-compose.yml -f etc/dev/docker-compose.yml'
dc exec -T php php bin/console doctrine:migrations:migrate -n
dc exec -T php php bin/console cache:clear
dc restart workers_events workers_users
dc up -d --no-deps catalog_outbox
```
Ne pas lancer make db/start. MySQL tmpfs ne survit pas à un arrêt : durabilité uniquement pendant la vie du serveur; sauvegarder et migrer vers volume persistant séparément.
## Transactional Outbox
ProductStore écrit les DomainMessages et leurs références outbox dans une seule transaction MySQL (même connexion DBAL que Broadway). Le relay indépendant lit une entrée verrouillée, recharge l'événement Broadway, publie avec publisher confirms AMQP, puis marque published_at. En cas d'échec, la transaction annule le marquage. Un crash après confirmation avant commit peut provoquer un doublon : at-least-once, pas exactly-once. Le relay traite une entrée à la fois, FIFO global, sans SKIP LOCKED ; un message poison peut bloquer le relay. Les erreurs sont visibles dans les logs, boucle de retry toutes les deux secondes.
## Inbox
Le consumer insère une clé stable UUIDv5 calculée à partir de l'aggregate et du playhead, puis appelle le projecteur dans la même transaction. Une clé déjà présente signifie que la projection a été traitée. Un échec annule les deux. Le rebuild hors ligne appelle directement le projecteur et doit arrêter aussi catalog_outbox ; il conserve les entrées inbox.
## Concurrency
Broadway a un index unique (uuid, playhead). Deux commandes concurrentes peuvent lire la même version, mais une seule peut écrire le prochain playhead. DuplicatePlayheadException est mappée sur HTTP 409. Relire puis décider de réessayer ; ne pas rejouer aveuglément une commande.
## Test de panne
```bash
dc stop catalog_outbox
# modifier le prix via PATCH existant; la commande doit réussir
dc exec -T php php bin/console app:catalog:outbox --status
dc exec -T mysql mysql -uroot -papi api -e "SELECT id,aggregate_id,playhead,published_at FROM catalog_outbox ORDER BY id"
# le read model conserve l'ancien prix
dc exec -T php php bin/console app:catalog:outbox --limit=100
dc start catalog_outbox
dc exec -T mysql mysql -uroot -papi api -e "SELECT consumer,aggregate_id,playhead FROM catalog_inbox"
```
## Retry et failed transport
Les retries Messenger existants restent configurés. Le transport failed utilise maintenant un exchange distinct pour éviter un retour vers events.
```bash
dc exec -T php php bin/console messenger:failed:show
dc exec -T php php bin/console messenger:failed:retry
```
## Limites
Catalogue seulement : User conserve son ancien mécanisme de publication. Les événements antérieurs à cette migration ne sont pas rétroactivement placés dans l'outbox. Le broker confirme la publication, pas l'exécution des consommateurs. Le relay suppose que la queue events est correctement déclarée par Messenger. Inbox couvre la projection SQL, pas un effet externe arbitraire. Correlation ID accepte un UUID HTTP X-Correlation-ID, causation ID est généré par commande persistée. Pas encore d'idempotence HTTP (Idempotency-Key), de test de charge ou de verrou distribué de maintenance. Les anciens hashes indexés/loggés ne sont pas effacés par le filtre ajouté. Ne pas exposer Elasticsearch. Les tests Docker restent à exécuter.
