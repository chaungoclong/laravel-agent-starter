<?php

declare(strict_types=1);

namespace App\Modules\Product\GetProduct;

use Illuminate\Http\JsonResponse;

final readonly class GetProductController
{
    public function __construct(private GetProductHandler $handler) {}

    public function __invoke(int $productId): JsonResponse
    {
        return new JsonResponse($this->handler->handle(new GetProductQuery($productId))->toArray());
    }
}
