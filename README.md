# Bro World — PHP 8.4 Microservices

Three independent Symfony 7.4 services using DDD, CQRS and Event Sourcing, with a shared Symfony Core Bundle.

| Service | Persistence | Responsibility |
|---|---|---|
| User | MySQL | Keycloak-linked profiles |
| Catalog | MySQL, Redis, Elasticsearch | Product lifecycle and search |
| Inventory | MySQL | Stock and reservations |
| Keycloak | PostgreSQL | Identity and access |

Kong routes REST APIs; RabbitMQ connects Catalog and Inventory asynchronously via transactional outbox and inbox. See [platform documentation](docs/platform/README.md).

## Local setup

```bash
./scripts/platform-up.sh
docker compose --env-file .env.microservices -f compose.microservices.yaml --profile tools up -d --no-deps adminer swagger-ui
```

- Kong: http://localhost:8100
- Keycloak: http://localhost:8081
- Adminer: http://localhost:8082
- Swagger: http://localhost:8083
- Optional smoke: `./scripts/platform-smoke.sh`

## Repository layout

- `services/`: independent applications, migrations and tests
- `packages/`: Shared Core Bundle and integration contracts
- `infrastructure/platform/`: Docker, Kong, Keycloak, OpenAPI
- `deployment/helm/bro-world/`: Kubernetes templates
- `scripts/`: platform lifecycle helpers

## Historical monolith

The obsolete root PHP 8.3 application and its CI/configuration have been removed from main. The complete historical source and documentation remain available at [the pre-cleanup commit](https://github.com/rami-aouinti/bro-world-cqrs-symfony-7/tree/a0f57769bc0b817474e7f1556e196c38944d4ce6). No legacy database has been migrated or deleted. Before stopping the historical MySQL container, run `./scripts/platform-backup-legacy.sh` and verify the backup. Never run `down -v` against historical data.

## Contributors ✨

Thanks goes to these wonderful people ([emoji key](https://allcontributors.org/docs/en/emoji-key)):

<!-- ALL-CONTRIBUTORS-LIST:START - Do not remove or modify this section -->
<!-- prettier-ignore-start -->
<!-- markdownlint-disable -->
<table>
  <tr>
    <td align="center"><a href="http://tacon.eu"><img src="https://avatars2.githubusercontent.com/u/2017676?v=4" width="100px;" alt=""/><br /><sub><b>Luis</b></sub></a><br /><a href="https://github.com/jorge07/symfony-6-es-cqrs-boilerplate/commits?author=Lutacon" title="Code">💻</a></td>
    <td align="center"><a href="https://github.com/cv65kr"><img src="https://avatars0.githubusercontent.com/u/9404962?v=4" width="100px;" alt=""/><br /><sub><b>Kajetan</b></sub></a><br /><a href="https://github.com/jorge07/symfony-6-es-cqrs-boilerplate/commits?author=cv65kr" title="Code">💻</a></td>
    <td align="center"><a href="https://coderslab.pl"><img src="https://avatars0.githubusercontent.com/u/2781079?v=4" width="100px;" alt=""/><br /><sub><b>Krzysztof Kowalski</b></sub></a><br /><a href="https://github.com/jorge07/symfony-6-es-cqrs-boilerplate/commits?author=kowalk" title="Code">💻</a></td>
    <td align="center"><a href="http://patryk.it"><img src="https://avatars3.githubusercontent.com/u/17459288?v=4" width="100px;" alt=""/><br /><sub><b>Patryk Woziński</b></sub></a><br /><a href="https://github.com/jorge07/symfony-6-es-cqrs-boilerplate/commits?author=patrykwozinski" title="Code">💻</a></td>
    <td align="center"><a href="https://github.com/jon-ht"><img src="https://avatars3.githubusercontent.com/u/17051512?v=4" width="100px;" alt=""/><br /><sub><b>jon-ht</b></sub></a><br /><a href="https://github.com/jorge07/symfony-6-es-cqrs-boilerplate/commits?author=jon-ht" title="Code">💻</a></td>
  </tr>
</table>

<!-- markdownlint-enable -->
<!-- prettier-ignore-end -->
<!-- ALL-CONTRIBUTORS-LIST:END -->

This project follows the [all-contributors](https://github.com/all-contributors/all-contributors) specification. Contributions of any kind welcome!


## Store customer account

Signed-in store users can open **Mon profil** to update their display name,
phone number and photo, and manage delivery addresses and demo cards. The
verified email comes from Keycloak. Saved addresses fill the checkout delivery
form. The payment screen requires the customer to select a demo card, which
supplies the approval or decline scenario used by the existing simulator.
Cards store a label and simulation scenario only.

For an existing local installation, rebuild the user service image, run
the User database migration, then recreate the user service and shop.

```bash
docker compose --env-file .env.microservices -f compose.microservices.yaml build user-service shop
docker compose --env-file .env.microservices -f compose.microservices.yaml run --rm user-migrate
docker compose --env-file .env.microservices -f compose.microservices.yaml up -d --no-deps user-service shop
```
