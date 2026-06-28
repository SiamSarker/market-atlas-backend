<?php

namespace App\Providers;

use App\MarketData\MarketDataProvider;
use App\MarketData\SyntheticMarketDataProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Swap this binding to plug in a real data source (e.g. a vendor HTTP API)
        // without touching the sync engine.
        $this->app->bind(MarketDataProvider::class, SyntheticMarketDataProvider::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
