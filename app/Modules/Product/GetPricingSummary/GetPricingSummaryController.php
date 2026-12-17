<?php

declare(strict_types=1);

namespace App\Modules\Product\GetPricingSummary;

use Illuminate\Http\JsonResponse;

final readonly class GetPricingSummaryController
{
    public function __construct(private GetPricingSummaryHandler $handler) {}

    public function __invoke(int $productId): JsonResponse
    {
        $summary = $this->handler->handle(new GetPricingSummaryQuery($productId));

        return new JsonResponse([
            'id' => $summary->id,
            'price' => $summary->price,
            'currency' => $summary->currency,
        ]);
    }
}
