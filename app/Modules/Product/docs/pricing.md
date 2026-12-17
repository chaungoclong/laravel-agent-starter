# Pricing

- Sample reads expose id (positive integer), price (decimal string) and currency (three uppercase letters).
- A missing product returns HTTP 404. Authentication is not configured in this public development example.
- Cache key: product:{id}:pricing:summary:v2; payload: PricingSummaryData; TTL: 300 seconds.
- Redis lock lease: 10 seconds; wait: 5 seconds. These demo values require tuning against observed read and write latency in an actual deployment.
- On lock timeout, return HTTP 503 with Retry-After; never fall back to an unlocked recomputation.
- Product updates and deletes hold the same per-product lock used by cache fills and invalidate the key after the database transaction commits. Direct database changes bypass this invalidation and can leave a cached value stale for its TTL.
- Inconsistent or stale payloads are recomputed inside the lock.
