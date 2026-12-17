<?php

declare(strict_types=1);

namespace Tests\Feature\Modules\Product;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ListProductsTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_products_with_decimal_string_prices_and_default_pagination(): void
    {
        $product = Product::query()->create(['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD']);

        $this->getJson('/api/products')->assertOk()->assertExactJson([
            'data' => [
                ['id' => $product->id, 'sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD'],
            ],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1, 'last_page' => 1],
        ]);
    }

    public function test_paginates_products_in_id_order(): void
    {
        $first = Product::query()->create(['sku' => 'Z-001', 'price' => '12.50', 'currency' => 'USD']);
        $second = Product::query()->create(['sku' => 'A-001', 'price' => '13.50', 'currency' => 'USD']);

        $this->getJson('/api/products?per_page=1')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $first->id);

        $this->getJson('/api/products?page=2&per_page=1')->assertOk()->assertExactJson([
            'data' => [
                ['id' => $second->id, 'sku' => 'A-001', 'price' => '13.50', 'currency' => 'USD'],
            ],
            'meta' => ['current_page' => 2, 'per_page' => 1, 'total' => 2, 'last_page' => 2],
        ]);
    }

    public function test_filters_by_exact_sku_before_paginating(): void
    {
        $match = Product::query()->create(['sku' => 'TEST-001', 'price' => '12.50', 'currency' => 'USD']);
        Product::query()->create(['sku' => 'TEST-001-B', 'price' => '13.50', 'currency' => 'USD']);

        $this->getJson('/api/products?sku=TEST-001&per_page=1')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.last_page', 1);

        $this->getJson('/api/products?sku=TEST-001&page=2&per_page=1')->assertOk()->assertExactJson([
            'data' => [],
            'meta' => ['current_page' => 2, 'per_page' => 1, 'total' => 1, 'last_page' => 1],
        ]);

        $this->getJson('/api/products?sku=TEST')->assertOk()->assertExactJson([
            'data' => [],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 0, 'last_page' => 1],
        ]);
    }

    public function test_rejects_invalid_filters_and_pagination(): void
    {
        $this->getJson('/api/products?sku[]=TEST-001&page=0&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sku', 'page', 'per_page']);
    }

    public function test_validates_filters_and_pagination_from_the_query_string(): void
    {
        $this->json('GET', '/api/products?per_page=1', ['sku' => [], 'page' => 0, 'per_page' => 101])
            ->assertOk()
            ->assertExactJson([
                'data' => [],
                'meta' => ['current_page' => 1, 'per_page' => 1, 'total' => 0, 'last_page' => 1],
            ]);
    }
}
