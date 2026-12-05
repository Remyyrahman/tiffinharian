<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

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
        $host = request()->headers->get('X-Forwarded-Host', request()->headers->get('Host', ''));

        if (str_contains(strtolower($host), '.preview.devinapps.com')) {
            URL::forceScheme('https');
        }
    }
}
