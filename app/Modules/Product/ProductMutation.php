<?php

declare(strict_types=1);

namespace App\Modules\Product;

use App\Models\Product;
use Closure;
use Illuminate\Contracts\Cache\Repository;

final readonly class ProductMutation
{
    public function __construct(
        private Product $product,
        private Repository $cache,
    ) {}

    /**
     * @template TResult
     *
     * @param  Closure(Product): TResult  $mutate
     * @return TResult
     */
    public function execute(int $productId, Closure $mutate): mixed
    {
        $key = PricingSummaryCache::key($productId);

        return PricingSummaryCache::synchronized($this->cache, $key, function () use ($productId, $mutate, $key): mixed {
            $result = $this->product->getConnection()->transaction(function () use ($productId, $mutate): mixed {
                $product = $this->product->newQuery()->lockForUpdate()->findOrFail($productId);

                return $mutate($product);
            });

            $this->cache->forget($key);

            return $result;
        });
    }
}
