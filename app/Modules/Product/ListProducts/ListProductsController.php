<?php

declare(strict_types=1);

namespace App\Modules\Product\ListProducts;

use Illuminate\Http\JsonResponse;

final readonly class ListProductsController
{
    private const int DEFAULT_PER_PAGE = 15;

    public function __construct(private ListProductsHandler $handler) {}

    public function __invoke(ListProductsRequest $request): JsonResponse
    {
        $input = $request->validated();

        $query = new ListProductsQuery(
            sku: $input['sku'] ?? null,
            page: (int) ($input['page'] ?? 1),
            perPage: (int) ($input['per_page'] ?? self::DEFAULT_PER_PAGE),
        );

        $result = $this->handler->handle($query);

        return new JsonResponse([
            'data' => $result->products,
            'meta' => [
                'current_page' => $result->currentPage,
                'per_page' => $result->perPage,
                'total' => $result->total,
                'last_page' => $result->lastPage,
            ],
        ]);
    }
}
