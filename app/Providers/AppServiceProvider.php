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
        $host = preg_replace('/:\d+$/', '', trim(explode(',', strtolower($host))[0]));

        if (preg_match('/^[a-z0-9.-]+\.preview\.devinapps\.com$/', $host) === 1) {
            URL::forceRootUrl('https://'.$host);
            URL::forceScheme('https');
        }
    }
}
