<?php

declare(strict_types=1);

namespace App\Modules\Product\GetProduct;

final readonly class GetProductQuery
{
    public function __construct(public int $productId) {}
}
