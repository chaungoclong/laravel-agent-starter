---
name: laravel-prevent-cache-stampede
description: Use when implementing or modifying concurrent Laravel caching, cache stampede protection, or double-checked locking. Skip simple unrelated cache reads.
---

1. Define a scoped, versioned cache key, payload and invalidation or freshness policy.
2. Create a unique sentinel with new stdClass(). Read get(key, sentinel); use strict identity to detect a miss.
3. On hit, validate the expected payload type and return without locking.
4. Obtain the store and require Illuminate\Contracts\Cache\LockProvider.
5. Acquire lock("lock:{key}", leaseSeconds)->block(waitSeconds, callback).
6. Recheck get(key, sentinel) inside the callback; return the existing valid result if another worker filled it.
7. Compute once, put with TTL, and return. Do not silently bypass a timeout or failed cache write.
8. Choose a shared lock-capable store (Redis), a lease longer than the expected compute duration, and bounded wait. The callback API releases the lock even if computation throws. A lease expiry can still allow overlapping work.
9. Test hit, miss, second check hit, unsupported stores, timeout and computation failure. Include a real shared-store check when possible.
