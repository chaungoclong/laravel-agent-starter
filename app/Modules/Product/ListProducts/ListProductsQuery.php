<?php

declare(strict_types=1);

namespace App\Modules\Product\ListProducts;

final readonly class ListProductsQuery
{
    public function __construct(
        public ?string $sku,
        public int $page,
        public int $perPage,
    ) {}
}
