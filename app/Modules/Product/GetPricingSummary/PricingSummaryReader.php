<?php

declare(strict_types=1);

namespace App\Modules\Product\GetPricingSummary;

interface PricingSummaryReader
{
    public function read(int $productId): GetPricingSummaryData;
}
