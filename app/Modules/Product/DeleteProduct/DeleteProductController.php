<?php

declare(strict_types=1);

namespace App\Modules\Product\DeleteProduct;

use Illuminate\Http\JsonResponse;

final readonly class DeleteProductController
{
    public function __construct(private DeleteProductHandler $handler) {}

    public function __invoke(int $productId): JsonResponse
    {
        $this->handler->handle(new DeleteProductCommand($productId));

        return new JsonResponse(null, 204);
    }
}
