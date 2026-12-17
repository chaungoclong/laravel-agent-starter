<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Product;

use App\Models\Product;
use App\Modules\Product\PricingSummaryCache;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class UpdateProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_only_supplied_fields_and_refreshes_cached_pricing(): void
    {
        $product = Product::query()->create(['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD']);
        $url = "/api/products/{$product->id}";
        $this->getJson("$url/pricing-summary")->assertOk()->assertJsonPath('price', '12.50');

        $this->patchJson("$url?sku=IGNORED", ['price' => '0'])->assertOk()->assertExactJson([
            'id' => $product->id,
            'sku' => 'TEST-001',
            'price' => '0.00',
            'currency' => 'USD',
        ]);

        $this->getJson("$url/pricing-summary")->assertOk()->assertJsonPath('price', '0.00');

        $this->patchJson($url, ['sku' => 'TEST-002', 'currency' => 'EUR'])->assertOk()->assertExactJson([
            'id' => $product->id,
            'sku' => 'TEST-002',
            'price' => '0.00',
            'currency' => 'EUR',
        ]);

        $this->getJson("$url/pricing-summary")->assertOk()->assertJsonPath('currency', 'EUR');
    }

    public function test_rejects_empty_and_invalid_patches(): void
    {
        $product = Product::query()->create(['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD']);
        $url = "/api/products/{$product->id}";

        $this->patchJson($url)->assertUnprocessable();
        $this->patchJson($url, ['currency' => 'USD', 'sku' => null, 'price' => '-12.501'])
            ->assertUnprocessable()->assertJsonValidationErrors(['sku', 'price']);
    }

    public function test_duplicate_sku_rolls_back_the_patch_and_preserves_cached_pricing(): void
    {
        $product = Product::query()->create(['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD']);
        Product::query()->create(['sku' => 'TEST-002', 'price' => '10.00', 'currency' => 'EUR']);

        $url = "/api/products/{$product->id}";
        $this->getJson("$url/pricing-summary")->assertOk();
        $cache = $this->app->make(Repository::class);
        $key = PricingSummaryCache::key($product->id);
        $cached = $cache->get($key);
        self::assertNotNull($cached);

        $this->patchJson($url, ['sku' => 'TEST-002', 'price' => '99.00'])
            ->assertConflict()->assertExactJson(['message' => 'A product with this SKU already exists.']);

        self::assertSame($cached, $cache->get($key));
        $this->getJson($url)->assertOk()->assertJsonPath('price', '12.50');
    }

    public function test_missing_and_invalid_ids_return_404(): void
    {
        $input = ['price' => '12.50'];

        $this->patchJson('/api/products/123', $input)->assertNotFound();
        $this->patchJson('/api/products/-1', $input)->assertNotFound();
    }
}
