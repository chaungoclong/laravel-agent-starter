# Laravel VSA API starter

Laravel 12 / PHP 8.4. Official laravel/laravel 12.x skeleton adapted to an API-only developer environment; no frontend toolchain. This is a development starter, not a production-hardened deployment.

## Prerequisites (Windows / WSL2)

- Docker Desktop with WSL integration or Docker Engine + Compose v2 (with `--wait` support).
- Bash, curl, Make (optional), and unzip. Run from a Linux filesystem under WSL for file permissions/performance; no host PHP or Composer required.
- Internet access for Docker images and Composer dependencies.

## Start

```bash
unzip laravel-vsa-starter.zip
cd laravel-vsa-starter
bash scripts/setup.sh
# or make setup
curl -H 'Accept: application/json' http://127.0.0.1:8000/api/products/1/pricing-summary
```

Expected fresh seed response: `{"id":1,"price":"199.90","currency":"USD"}`.

List products with `GET /api/products?page=1&per_page=15&sku=DEMO-001`. All three query parameters are optional. The list is ordered by ascending ID, with an optional exact SKU filter and 1–100 items per page. The JSON response includes `data` (product ID, SKU, decimal-string price, and currency) and `meta` (`current_page`, `per_page`, `total`, and `last_page`).

| Endpoint | Success |
| --- | --- |
| `POST /api/products` | `201` with the product and its `Location` |
| `GET /api/products/{productId}` | `200` with the product |
| `PATCH /api/products/{productId}` | `200` with the updated product |
| `DELETE /api/products/{productId}` | `204` with an empty body |

Create a product with `{"sku":"DEMO-002","price":"12.50","currency":"USD"}`. A patch accepts any non-empty subset of these fields. Send prices as non-negative decimal strings with up to ten digits before the decimal point and up to two after it. The response formats prices with two decimal places. Duplicate SKUs return `409`, invalid fields return `422`, and missing products return `404`. Deletion permanently removes the product. Updates and deletes invalidate cached pricing.

Compose starts PHP CLI dev server (4 workers), PostgreSQL 17, and Redis 7. Data persists in Docker named volumes. API binds only to 127.0.0.1; DB/Redis have no published ports. Local example credentials are not deployment secrets. Set API_PORT, LOCAL_UID/GID and DB credentials in .env as needed. Use `API_BASE_URL` for the concurrency script if API_PORT differs.

Initial setup installs dependencies and generates composer.lock if absent, creates the local application key, migrates and seeds an example product. Commit the generated composer.lock before sharing or deploying. The supplied ZIP contains neither vendor nor composer.lock; dependency resolution happens on first setup. Re-running setup will not reset the DB or overwrite an existing APP_KEY. Changing DB credentials after creating the volume requires changing the actual DB role/password as well.

## Commands

```bash
make up
make api
make artisan ARGS="route:list"
make composer ARGS="install"
make analyse
make lint
make test
make check
make logs
make down
```

Equivalent verification:
```bash
docker compose exec api vendor/bin/phpstan analyse
docker compose exec api vendor/bin/pint --test
docker compose exec api php artisan test
```

Tests force SQLite in memory and array cache. To run a basic shared Redis smoke check against the seeded stack (not while other users are exercising the demo):

```bash
bash scripts/verify-cache-concurrency.sh
```

This invalidates the demo key, launches 16 HTTP requests, checks equivalent successful responses, and checks the compute-log count. Unit tests simulate the second-check race deterministically; smoke success is not proof of strong locking guarantees under every failure/lease expiry.

## Agent setup

- Root AGENTS.md is an instruction router; it contains no duplicated PHP rules.
- docs/architecture.md, docs/conventions/php-laravel.md, docs/testing.md are the project-specific references.
- .agents/skills/ holds task-specific workflows; name and description aid discovery.
- app/Modules/Product/AGENTS.md routes only Product-specific instructions (module file paths are relative to that module).
- Product slices use CQRS. See `Product/CreateProduct` for a command and its handler, and `Product/GetPricingSummary` for a query and its handler.
- Try asking an agent to add a Product slice or change cache behavior and inspect the documents it loads and the files it edits. Do not give it irrelevant modules to fix.

## Limitations

The sample endpoints are publicly accessible on the local-only dev server. Direct database changes can leave pricing reads stale for up to 300 seconds. Lock lease and wait are illustrative and must be tuned for read and write duration. Cross-process contention depends on Redis availability and lease duration. PHPStan level 6 covers application code; the verification commands operate inside Docker. No frontend assets or Node.js are necessary.

Source skeleton: https://github.com/laravel/laravel/tree/12.x (MIT), snapshot e90c74ca717e9082d7463a2db50814fe565a3e44.

GitHub Actions workflow `.github/workflows/verify.yml` builds the same Docker development stack and runs each quality gate. See `docs/verification-status.md` for checks performed while generating the ZIP and checks still to run.
