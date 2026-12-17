<?php

declare(strict_types=1);

use App\Modules\Product\GetPricingSummary\GetPricingSummaryController;
use Illuminate\Support\Facades\Route;

Route::get('/products/{productId}/pricing-summary', GetPricingSummaryController::class)
    ->where('productId', '[1-9][0-9]{0,17}');
