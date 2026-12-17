<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Product;

use App\Models\Product;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Cache\Store;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DeleteProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletes_the_product_and_invalidates_cached_pricing(): void
    {
        $product = Product::query()->create(['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD']);
        $url = "/api/products/{$product->id}";
        $this->getJson("$url/pricing-summary")->assertOk();

        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
        $this->getJson("$url/pricing-summary")->assertNotFound();
        $this->getJson('/api/products')->assertOk()->assertJsonPath('meta.total', 0);
        $this->deleteJson($url)->assertNotFound();
    }

    public function test_invalid_id_returns_404(): void
    {
        $this->deleteJson('/api/products/0')->assertNotFound();
    }

    public function test_lock_timeout_leaves_the_product_in_place(): void
    {
        $product = Product::query()->create(['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD']);
        $lock = $this->createMock(Lock::class);
        $lock->expects(self::once())->method('block')->willThrowException(new LockTimeoutException);
        $store = $this->createMockForIntersectionOfInterfaces([Store::class, LockProvider::class]);
        $store->expects(self::once())->method('lock')
            ->with("lock:product:{$product->id}:pricing:summary:v2", 10)->willReturn($lock);
        $cache = $this->createMock(Repository::class);
        $cache->method('getStore')->willReturn($store);
        $cache->expects(self::never())->method('forget');
        $this->app->instance(Repository::class, $cache);

        $this->deleteJson("/api/products/{$product->id}")->assertServiceUnavailable()
            ->assertHeader('Retry-After', '2');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
