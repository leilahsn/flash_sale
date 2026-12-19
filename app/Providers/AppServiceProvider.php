<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Events\OrderCreated;
use App\Listeners\ProcessOrderCreatedListener;
use Illuminate\Support\Facades\Event;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(
            OrderCreated::class,
            ProcessOrderCreatedListener::class
        );
    }
}
