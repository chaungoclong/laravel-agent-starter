<?php

declare(strict_types=1);

namespace App\Modules\Product\UpdateProduct;

final readonly class UpdateProductCommand
{
    public function __construct(
        public int $productId,
        public ?string $sku,
        public ?string $price,
        public ?string $currency,
    ) {}
}
