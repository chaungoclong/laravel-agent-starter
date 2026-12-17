<?php

declare(strict_types=1);

use App\Modules\Product\CreateProduct\CreateProductController;
use App\Modules\Product\DeleteProduct\DeleteProductController;
use App\Modules\Product\GetPricingSummary\GetPricingSummaryController;
use App\Modules\Product\GetProduct\GetProductController;
use App\Modules\Product\ListProducts\ListProductsController;
use App\Modules\Product\UpdateProduct\UpdateProductController;
use Illuminate\Support\Facades\Route;

Route::get('/products', ListProductsController::class);
Route::post('/products', CreateProductController::class);

Route::prefix('/products/{productId}')->where(['productId' => '[1-9][0-9]{0,17}'])->group(function (): void {
    Route::get('/', GetProductController::class)->name('products.show');
    Route::patch('/', UpdateProductController::class);
    Route::delete('/', DeleteProductController::class);
    Route::get('/pricing-summary', GetPricingSummaryController::class);
});
