<?php

declare(strict_types=1);

namespace App\Modules\Product\CreateProduct;

use App\Modules\Product\ProductRequest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;

final readonly class CreateProductController
{
    public function __construct(private CreateProductHandler $handler) {}

    public function __invoke(ProductRequest $request): JsonResponse
    {
        $input = $request->validated();

        $command = new CreateProductCommand(
            sku: $input['sku'],
            price: $input['price'],
            currency: $input['currency'],
        );

        try {
            $product = $this->handler->handle($command);
        } catch (UniqueConstraintViolationException) {
            return new JsonResponse(['message' => 'A product with this SKU already exists.'], 409);
        }

        return new JsonResponse($product->toArray(), 201, ['Location' => route('products.show', $product->id)]);
    }
}
