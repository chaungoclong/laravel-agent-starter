#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
export LOCAL_UID="${LOCAL_UID:-$(id -u)}"
export LOCAL_GID="${LOCAL_GID:-$(id -g)}"
if [[ ! -f .env ]]; then
  cp .env.example .env
  # Preserve the current WSL/Linux user's ownership for later compose commands.
  sed -i "s/^LOCAL_UID=.*/LOCAL_UID=$LOCAL_UID/;s/^LOCAL_GID=.*/LOCAL_GID=$LOCAL_GID/" .env
fi
mkdir -p bootstrap/cache storage/framework/{cache/data,sessions,views} storage/logs
docker compose build api
docker compose up -d --wait db redis
docker compose run --rm api composer install --no-interaction --prefer-dist
if ! grep -Eq '^APP_KEY=.+$' .env; then
  docker compose run --rm api php artisan key:generate
fi
docker compose run --rm api php artisan migrate --seed --force
docker compose up -d --wait api
echo "Ready. Run make check; sample: curl http://127.0.0.1:${API_PORT:-8000}/api/products/1/pricing-summary"
