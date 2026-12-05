<?php

namespace App\Providers;

use App\Http\Responses\Auth\LogoutResponse;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(LogoutResponseContract::class, LogoutResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (! config('app.asset_url')) {
            config(['app.asset_url' => '/']);
        }

        if (! in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1'], true)) {
            URL::forceScheme('https');
        }
    }
}
