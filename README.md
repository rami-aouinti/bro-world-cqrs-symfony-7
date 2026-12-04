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

## Local commerce volume fixtures

With the Shop, Commerce workers and DummyJSON feed already running:

```bash
bash scripts/platform-returns-up.sh
bash scripts/platform-seed-commerce.sh
```

On a fresh local installation, run `bash scripts/platform-browser-up.sh --demo` first. The fixture command reads published, individually stocked DummyJSON products already in Catalog. It creates Keycloak customers and User profiles, adds supplier offers to those products, and exercises the normal Order, Inventory, simulated Payment, Shipping and Returns APIs. Run it on the local demo stack with other stock writers paused. It receives stock in small batches as needed and consumes stock for paid orders.

| Default workload | Expected result |
|---|---|
| 100 customers and 100 suppliers | Ten orders per customer and at least one product offer per supplier |
| 1,000 orders | 850 paid, 100 cancelled after a declined payment, 50 pending |
| 950 simulated payments | 750 captured, 100 declined, 50 fully refunded, 50 partially refunded |
| 300 returns on delivered orders | 50 requested, 50 approved, 50 rejected, 150 inspected (including the 100 confirmed refunds) |

```bash
# Preview a distribution without writing any records
bash scripts/platform-seed-commerce.sh --plan --users 100 --suppliers 100 --orders 5000

# Extend the same dataset to 5,000 orders
bash scripts/platform-seed-commerce.sh --orders 5000

# Show the username and password for the first generated Shop customer
bash scripts/platform-seed-commerce.sh --login 1
```

Open the Shop at `http://localhost:5173` to see a customer's orders, or the Admin at `http://localhost:5173/admin/` to inspect suppliers, payments and returns. Credentials are specific to the local `commerce-fixture-data` volume. The runner temporarily registers a confidential Keycloak client for the run and removes it on exit. An interrupted run can reuse its own client. The fixture customer accounts remain available for normal Shop login.

Keep the same user and supplier counts when increasing the order target. Repeating a run checks existing orders, payments and RMA states and resumes unfinished work. A smaller target processes a subset of the dataset. The final JSON includes observed status counts, elapsed time and p50/p95/max for checkout requests executed in this run. Timings include gateway waits and measure sequential fixture traffic.

### Keycloak admin login returns HTTP 401

The fixture runner signs in to the `master` realm with `admin` and the Compose value of `KEYCLOAK_ADMIN_PASSWORD` by default. Keycloak stores accounts in its database. If the env file changed after the server was initialized, first check the credentials configured on the running container. The check signs in and reads the client list without creating fixture records.

```bash
bash scripts/platform-seed-commerce.sh --running-admin --check-auth
# Once the check succeeds, use the same credentials for the seed
bash scripts/platform-seed-commerce.sh --running-admin
```

If that login is also rejected, use `bash scripts/platform-seed-commerce.sh --ask-admin` and enter the current `master` administrator username and password. Password input is hidden. The launcher accepts the credential option first. For unattended runs, supply `FIXTURE_ADMIN_USERNAME` and `FIXTURE_ADMIN_PASSWORD` through the process environment. If admin access has been lost, follow the [Keycloak admin recovery guide](https://www.keycloak.org/server/bootstrap-admin-recovery) with the existing database.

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

## Public VPS deployment

See [STRATO / Plesk deployment](docs/platform/production.md) for the production overlay and upgrade scripts. Local development defaults remain unchanged.
