<?php

namespace App\Providers;

use App\Services\ClassBookingService;
use App\Services\SubscriptionService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SubscriptionService::class);
        $this->app->singleton(ClassBookingService::class);
    }

    public function boot(): void
    {
        //
    }
}
