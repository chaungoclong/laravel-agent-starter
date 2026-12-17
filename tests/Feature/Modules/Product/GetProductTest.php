<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Product;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GetProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_the_detail_of_an_existing_product(): void
    {
        $product = Product::query()->create(['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD']);

        $this->getJson("/api/products/{$product->id}")->assertOk()->assertExactJson([
            'id' => $product->id,
            'sku' => 'TEST-001',
            'price' => '12.50',
            'currency' => 'USD',
        ]);
    }

    public function test_missing_and_invalid_ids_return_404(): void
    {
        $this->getJson('/api/products/123')->assertNotFound();
        $this->getJson('/api/products/0')->assertNotFound();
        $this->getJson('/api/products/not-a-number')->assertNotFound();
        $this->getJson('/api/products/1000000000000000000')->assertNotFound();
    }
}
