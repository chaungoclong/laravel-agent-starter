<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Product;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CreateProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_a_product_and_returns_its_location(): void
    {
        $response = $this->postJson('/api/products', [
            'sku' => 'NEW-001',
            'price' => '9999999999.9',
            'currency' => 'USD',
        ])->assertCreated();

        $id = $response->json('id');
        $response->assertHeader('Location', url("/api/products/{$id}"))
            ->assertExactJson([
                'id' => $id,
                'sku' => 'NEW-001',
                'price' => '9999999999.90',
                'currency' => 'USD',
            ]);

        $this->assertIsInt($id);
        $this->getJson("/api/products/{$id}")->assertOk()->assertExactJson($response->json());
    }

    public function test_rejects_invalid_product_fields(): void
    {
        $this->postJson('/api/products', [
            'sku' => str_repeat('X', 256),
            'price' => '10000000000.00',
            'currency' => 'usd',
        ])->assertUnprocessable()->assertJsonValidationErrors(['sku', 'price', 'currency']);

        $this->postJson('/api/products?sku=QUERY-001', [
            'price' => 12.5,
            'currency' => 'USD',
        ])->assertUnprocessable()->assertJsonValidationErrors(['sku', 'price']);

        $this->assertDatabaseCount('products', 0);
    }

    public function test_duplicate_sku_returns_a_conflict(): void
    {
        $input = ['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD'];
        $this->postJson('/api/products', $input)->assertCreated();

        $this->postJson('/api/products', $input)->assertConflict()->assertExactJson([
            'message' => 'A product with this SKU already exists.',
        ]);

        $this->assertDatabaseCount('products', 1);
    }
}
