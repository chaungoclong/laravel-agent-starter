<?php

declare(strict_types=1);

namespace App\Providers;

use App\Modules\Product\GetPricingSummary\EloquentPricingSummaryReader;
use App\Modules\Product\GetPricingSummary\PricingSummaryReader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PricingSummaryReader::class, EloquentPricingSummaryReader::class);
    }

    public function boot(): void {}
}
