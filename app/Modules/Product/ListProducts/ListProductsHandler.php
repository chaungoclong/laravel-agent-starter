<?php

declare(strict_types=1);

namespace App\Modules\Product\ListProducts;

use App\Models\Product;

final readonly class ListProductsHandler
{
    public function __construct(private Product $product) {}

    public function handle(ListProductsQuery $query): ListProductsData
    {
        $productsQuery = $this->product->newQuery()->orderBy('id');

        if ($query->sku !== null) {
            $productsQuery->where('sku', $query->sku);
        }

        $pageOfProducts = $productsQuery->paginate($query->perPage, ['id', 'sku', 'price', 'currency'], 'page', $query->page);
        $products = [];

        foreach ($pageOfProducts->items() as $product) {
            $products[] = [
                'id' => $product->id,
                'sku' => $product->sku,
                'price' => $product->price,
                'currency' => $product->currency,
            ];
        }

        return new ListProductsData(
            products: $products,
            currentPage: $pageOfProducts->currentPage(),
            perPage: $pageOfProducts->perPage(),
            total: $pageOfProducts->total(),
            lastPage: $pageOfProducts->lastPage(),
        );
    }
}
