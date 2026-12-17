<?php

declare(strict_types=1);

namespace App\Modules\Product\CreateProduct;

use App\Models\Product;
use App\Modules\Product\ProductData;

final readonly class CreateProductHandler
{
    public function __construct(private Product $product) {}

    public function handle(CreateProductCommand $command): ProductData
    {
        $product = $this->product->newQuery()->create([
            'sku' => $command->sku,
            'price' => $command->price,
            'currency' => $command->currency,
        ]);

        return ProductData::fromProduct($product);
    }
}
