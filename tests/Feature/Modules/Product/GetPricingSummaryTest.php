<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Product;

use App\Models\Product;
use App\Modules\Product\GetPricingSummary\PricingSummaryData;
use App\Modules\Product\PricingSummaryCache;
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
        $key = PricingSummaryCache::key($product->id);
        self::assertInstanceOf(PricingSummaryData::class, $cache->get($key));

        // A direct database write bypasses the Product API's invalidation.
        $product->update(['price' => '13.00']);
        $this->getJson($url)->assertOk()->assertJsonPath('price', '12.50');

        $cache->forget($key);
        $this->getJson($url)->assertOk()->assertJsonPath('price', '13.00');
    }

    public function test_replaces_an_invalid_cached_summary(): void
    {
        $product = Product::query()->create(['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD']);
        $cache = $this->app->make(Repository::class);
        $key = PricingSummaryCache::key($product->id);
        $cache->put($key, ['legacy' => true], 300);

        $this->getJson("/api/products/{$product->id}/pricing-summary")
            ->assertOk()->assertJsonPath('price', '12.50');

        self::assertInstanceOf(PricingSummaryData::class, $cache->get($key));
    }

    public function test_missing_product_returns_404_and_releases_the_lock_without_caching(): void
    {
        $this->getJson('/api/products/123/pricing-summary')->assertNotFound();

        $cache = $this->app->make(Repository::class);
        $key = PricingSummaryCache::key(123);
        self::assertNull($cache->get($key));
        self::assertTrue(PricingSummaryCache::synchronized($cache, $key, static fn (): bool => true));
    }

    public function test_invalid_product_id_returns_404(): void
    {
        $this->getJson('/api/products/not-a-number/pricing-summary')->assertNotFound();
        $this->getJson('/api/products/0/pricing-summary')->assertNotFound();
    }
}
