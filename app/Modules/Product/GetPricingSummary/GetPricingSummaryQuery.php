<?php

declare(strict_types=1);

namespace App\Modules\Product\GetPricingSummary;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use LogicException;
use Psr\Log\LoggerInterface;
use RuntimeException;
use stdClass;

final readonly class GetPricingSummaryQuery
{
    private const int CACHE_TTL = 300;

    private const int LOCK_TTL = 10;

    private const int LOCK_WAIT = 5;

    public function __construct(
        private Repository $cache,
        private PricingSummaryReader $reader,
        private LoggerInterface $logger,
    ) {}

    public function execute(int $productId): GetPricingSummaryData
    {
        $key = self::cacheKey($productId);
        $miss = new stdClass;
        $cached = $this->cache->get($key, $miss);

        if ($cached !== $miss && $cached instanceof GetPricingSummaryData && $cached->id === $productId) {
            return $cached;
        }

        $store = $this->cache->getStore();

        if (! $store instanceof LockProvider) {
            throw new LogicException('Pricing cache requires a lock-capable store.');
        }

        $result = $store->lock("lock:{$key}", self::LOCK_TTL)->block(
            self::LOCK_WAIT,
            function () use ($key, $miss, $productId): GetPricingSummaryData {
                $cached = $this->cache->get($key, $miss);

                if ($cached !== $miss && $cached instanceof GetPricingSummaryData && $cached->id === $productId) {
                    return $cached;
                }

                $this->logger->info('Fetching product pricing.', ['product_id' => $productId]);
                $summary = $this->reader->read($productId);

                if (! $this->cache->put($key, $summary, self::CACHE_TTL)) {
                    throw new RuntimeException('Failed to cache the product pricing summary.');
                }

                return $summary;
            },
        );

        if (! $result instanceof GetPricingSummaryData) {
            throw new LogicException('Unexpected cache lock result.');
        }

        return $result;
    }

    public static function cacheKey(int $productId): string
    {
        return "product:{$productId}:pricing:summary:v1";
    }
}
