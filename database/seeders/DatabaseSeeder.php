<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Product::query()->firstOrCreate(
            ['sku' => 'DEMO-001'],
            ['price' => '199.90', 'currency' => 'USD'],
        );
    }
}
