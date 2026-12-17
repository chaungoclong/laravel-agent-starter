<?php

declare(strict_types=1);

namespace App\Modules\Product;

use App\Models\Product;

final readonly class ProductData
{
    public function __construct(
        public int $id,
        public string $sku,
        public string $price,
        public string $currency,
    ) {}

    public static function fromProduct(Product $product): self
    {
        return new self($product->id, $product->sku, $product->price, $product->currency);
    }

    /**
     * @return array{id: int, sku: string, price: string, currency: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'price' => $this->price,
            'currency' => $this->currency,
        ];
    }
}
