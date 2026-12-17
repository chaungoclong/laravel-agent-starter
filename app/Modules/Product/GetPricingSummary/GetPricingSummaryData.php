<?php

declare(strict_types=1);

namespace App\Modules\Product\GetPricingSummary;

final readonly class GetPricingSummaryData
{
    public function __construct(
        public int $id,
        public string $price,
        public string $currency,
    ) {}
}
