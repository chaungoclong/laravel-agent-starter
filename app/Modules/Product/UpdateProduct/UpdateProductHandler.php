<?php

declare(strict_types=1);

namespace App\Modules\Product\UpdateProduct;

use App\Models\Product;
use App\Modules\Product\ProductData;
use App\Modules\Product\ProductMutation;
use RuntimeException;

final readonly class UpdateProductHandler
{
    public function __construct(private ProductMutation $mutation) {}

    public function handle(UpdateProductCommand $command): ProductData
    {
        $attributes = array_filter([
            'sku' => $command->sku,
            'price' => $command->price,
            'currency' => $command->currency,
        ], static fn (?string $value): bool => $value !== null);

        return $this->mutation->execute($command->productId, static function (Product $product) use ($attributes): ProductData {
            if (! $product->update($attributes)) {
                throw new RuntimeException('Failed to update the product.');
            }

            return ProductData::fromProduct($product);
        });
    }
}
