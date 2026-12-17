<?php

declare(strict_types=1);

namespace App\Modules\Product\UpdateProduct;

use App\Modules\Product\ProductRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

final readonly class UpdateProductController
{
    public function __construct(private UpdateProductHandler $handler) {}

    public function __invoke(ProductRequest $request, int $productId): JsonResponse
    {
        $input = $request->validated();

        $command = new UpdateProductCommand(
            productId: $productId,
            sku: $input['sku'] ?? null,
            price: $input['price'] ?? null,
            currency: $input['currency'] ?? null,
        );

        try {
            $product = $this->handler->handle($command);
        } catch (UniqueConstraintViolationException) {
            return new JsonResponse(['message' => 'A product with this SKU already exists.'], 409);
        }

        return new JsonResponse($product->toArray());
    }
}
