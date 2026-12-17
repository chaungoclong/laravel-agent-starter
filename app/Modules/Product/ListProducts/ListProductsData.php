<?php

declare(strict_types=1);

namespace App\Modules\Product\ListProducts;

final readonly class ListProductsData
{
    /**
     * @param  list<array{id: int, sku: string, price: string, currency: string}>  $products
     */
    public function __construct(
        public array $products,
        public int $currentPage,
        public int $perPage,
        public int $total,
        public int $lastPage,
    ) {}
}
