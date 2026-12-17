#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
url="${API_BASE_URL:-http://127.0.0.1:8000}/api/products/1/pricing-summary"
tmp="$(mktemp -d)"
trap 'rm -rf "$tmp"' EXIT

# Only use on the isolated local demo stack. Clear exactly the demo key.
docker compose exec -T api php artisan tinker --execute='app(\Illuminate\Contracts\Cache\Repository::class)->forget(\App\Modules\Product\GetPricingSummary\GetPricingSummaryQuery::cacheKey(1));'
count() {
    docker compose exec -T api sh -c 'if [ -f storage/logs/laravel.log ]; then grep -Fc "Fetching product pricing." storage/logs/laravel.log || true; else echo 0; fi' | tr -d '\r'
}
before="$(count)"
pids=()
for i in $(seq 1 16); do
    curl --fail --silent --show-error --max-time 20 "$url" > "$tmp/$i.json" &
    pids+=("$!")
done
failed=0
for pid in "${pids[@]}"; do
    wait "$pid" || failed=1
done
[[ "$failed" == 0 ]] || { echo "HTTP request failed"; exit 1; }
for i in $(seq 2 16); do cmp "$tmp/1.json" "$tmp/$i.json"; done
after="$(count)"
echo "16 identical successful responses; pricing compute log delta: $((after - before))"
[[ "$((after - before))" == 1 ]]
