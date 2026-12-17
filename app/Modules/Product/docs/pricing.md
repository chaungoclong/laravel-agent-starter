# Pricing

- Sample reads expose id (positive integer), price (decimal string) and currency (three uppercase letters).
- A missing product returns HTTP 404. Authentication is not configured in this public development example.
- Cache key: product:{id}:pricing:summary:v1; payload: GetPricingSummaryData; TTL: 300 seconds.
- Redis lock lease: 10 seconds; wait: 5 seconds. These demo values require tuning against observed DB latency in an actual deployment.
- On lock timeout, return HTTP 503 with Retry-After; never fall back to an unlocked recomputation.
- This starter has no price write endpoint. Price updates must invalidate the corresponding versioned cache key after commit and coordinate with concurrent fills; until then, cached reads may be stale for the TTL.
- Inconsistent or stale payloads are recomputed inside the lock.
