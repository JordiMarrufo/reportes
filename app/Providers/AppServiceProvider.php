<?php

namespace App\Providers;

use App\Contracts\BitelConnectionInterface;
use App\Services\BitelConnectionManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(BitelConnectionInterface::class, fn ($app) => $app->make(BitelConnectionManager::class)->connection());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
