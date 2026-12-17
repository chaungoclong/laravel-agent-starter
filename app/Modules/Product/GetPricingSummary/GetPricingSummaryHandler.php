<?php

declare(strict_types=1);

namespace App\Modules\Product\GetPricingSummary;

use App\Models\Product;
use App\Modules\Product\PricingSummaryCache;
use Illuminate\Contracts\Cache\Repository;
use Psr\Log\LoggerInterface;
use RuntimeException;
use stdClass;

final readonly class GetPricingSummaryHandler
{
    private const int CACHE_TTL = 300;

    public function __construct(
        private Repository $cache,
        private Product $product,
        private LoggerInterface $logger,
    ) {}

    public function handle(GetPricingSummaryQuery $query): PricingSummaryData
    {
        $productId = $query->productId;
        $key = PricingSummaryCache::key($productId);
        $miss = new stdClass;
        $cached = $this->cache->get($key, $miss);

        if ($cached !== $miss && $cached instanceof PricingSummaryData && $cached->id === $productId) {
            return $cached;
        }

        return PricingSummaryCache::synchronized(
            $this->cache,
            $key,
            function () use ($key, $miss, $productId): PricingSummaryData {
                $cached = $this->cache->get($key, $miss);

                if ($cached !== $miss && $cached instanceof PricingSummaryData && $cached->id === $productId) {
                    return $cached;
                }

                $this->logger->info('Fetching product pricing.', ['product_id' => $productId]);
                $product = $this->product->newQuery()->findOrFail($productId);
                $summary = new PricingSummaryData(
                    id: $product->id,
                    price: $product->price,
                    currency: $product->currency,
                );

                if (! $this->cache->put($key, $summary, self::CACHE_TTL)) {
                    throw new RuntimeException('Failed to cache the product pricing summary.');
                }

                return $summary;
            },
        );
    }
}
