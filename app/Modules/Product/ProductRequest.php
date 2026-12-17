<?php

declare(strict_types=1);

namespace App\Modules\Product;

use Illuminate\Foundation\Http\FormRequest;

final class ProductRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        $creating = $this->isMethod('POST');

        return [
            'sku' => [$creating ? 'required' : 'required_without_all:price,currency', 'filled', 'string', 'max:255', 'regex:/\A[^\x00]+\z/'],
            'price' => [$creating ? 'required' : 'required_without_all:sku,currency', 'filled', 'string', 'regex:/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/'],
            'currency' => [$creating ? 'required' : 'required_without_all:sku,price', 'filled', 'string', 'regex:/\A[A-Z]{3}\z/'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return $this->isJson() ? $this->json()->all() : $this->request->all();
    }
}
