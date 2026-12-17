<?php

declare(strict_types=1);

namespace App\Modules\Product\DeleteProduct;

use App\Models\Product;
use App\Modules\Product\ProductMutation;
use RuntimeException;

final readonly class DeleteProductHandler
{
    public function __construct(private ProductMutation $mutation) {}

    public function handle(DeleteProductCommand $command): void
    {
        $this->mutation->execute($command->productId, static function (Product $product): void {
            if (! $product->delete()) {
                throw new RuntimeException('Failed to delete the product.');
            }
        });
    }
}
