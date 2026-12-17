<?php

declare(strict_types=1);

namespace App\Modules\Product\GetProduct;

use App\Models\Product;
use App\Modules\Product\ProductData;

final readonly class GetProductHandler
{
    public function __construct(private Product $product) {}

    public function handle(GetProductQuery $query): ProductData
    {
        return ProductData::fromProduct($this->product->newQuery()->findOrFail($query->productId));
    }
}
