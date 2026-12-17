<?php

declare(strict_types=1);

namespace App\Modules\Product\GetPricingSummary;

use App\Models\Product;

final readonly class EloquentPricingSummaryReader implements PricingSummaryReader
{
    public function __construct(private Product $product) {}

    public function read(int $productId): GetPricingSummaryData
    {
        $product = $this->product->newQuery()->findOrFail($productId);

        return new GetPricingSummaryData(
            id: $product->id,
            price: $product->price,
            currency: $product->currency,
        );
    }
}
