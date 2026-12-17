<?php

declare(strict_types=1);

namespace App\Modules\Product\CreateProduct;

final readonly class CreateProductCommand
{
    public function __construct(
        public string $sku,
        public string $price,
        public string $currency,
    ) {}
}
