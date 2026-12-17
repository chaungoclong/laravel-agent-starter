<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Product;

use App\Models\Product;
use App\Modules\Product\GetPricingSummary\GetPricingSummaryData;
use App\Modules\Product\GetPricingSummary\GetPricingSummaryQuery;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GetPricingSummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_and_caches_a_pricing_summary(): void
    {
        $product = Product::query()->create([
            'sku' => 'TEST-001',
            'price' => '12.50',
            'currency' => 'USD',
        ]);

        $url = "/api/products/{$product->id}/pricing-summary";

        $this->getJson($url)->assertOk()->assertExactJson([
            'id' => $product->id,
            'price' => '12.50',
            'currency' => 'USD',
        ]);

        $cache = $this->app->make(Repository::class);
        $key = GetPricingSummaryQuery::cacheKey($product->id);
        self::assertInstanceOf(GetPricingSummaryData::class, $cache->get($key));

        // This starter promises bounded staleness, not immediate write invalidation.
        $product->update(['price' => '13.00']);
        $this->getJson($url)->assertOk()->assertJsonPath('price', '12.50');

        $cache->forget($key);
        $this->getJson($url)->assertOk()->assertJsonPath('price', '13.00');
    }

    public function test_missing_product_returns_404(): void
    {
        $this->getJson('/api/products/123/pricing-summary')->assertNotFound();

        $cache = $this->app->make(Repository::class);
        self::assertNull($cache->get(GetPricingSummaryQuery::cacheKey(123)));
    }

    public function test_invalid_product_id_returns_404(): void
    {
        $this->getJson('/api/products/not-a-number/pricing-summary')->assertNotFound();
        $this->getJson('/api/products/0/pricing-summary')->assertNotFound();
    }
}
