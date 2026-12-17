<?php

declare(strict_types=1);

namespace App\Modules\Product\GetPricingSummary;

final readonly class GetPricingSummaryQuery
{
    public function __construct(public int $productId) {}
}
