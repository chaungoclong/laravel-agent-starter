<?php

declare(strict_types=1);

namespace App\Modules\Product;

use Closure;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use LogicException;

final class PricingSummaryCache
{
    private const int LEASE = 10;

    private const int WAIT = 5;

    public static function key(int $productId): string
    {
        return "product:{$productId}:pricing:summary:v2";
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public static function synchronized(Repository $cache, string $key, Closure $callback): mixed
    {
        $store = $cache->getStore();

        if (! $store instanceof LockProvider) {
            throw new LogicException('Pricing cache requires a lock-capable store.');
        }

        return $store->lock("lock:{$key}", self::LEASE)->block(self::WAIT, $callback);
    }
}
