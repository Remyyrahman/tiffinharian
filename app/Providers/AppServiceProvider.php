<?php

namespace App\Providers;

use App\Http\Responses\Auth\LogoutResponse;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Filament\Support\Assets\Css;
use Filament\Support\Facades\FilamentAsset;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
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
        FilamentAsset::appVersion(substr(md5_file(resource_path('css/filament-admin.css')), 0, 12));
        FilamentAsset::register([
            Css::make('tiffin-admin-theme', resource_path('css/filament-admin.css')),
        ]);

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn (): string => view('filament.pwa-head')->render(),
        );

        FilamentView::registerRenderHook(
            PanelsRenderHook::BODY_END,
            fn (): string => view('filament.pwa-scripts')->render(),
        );

        if (! config('app.asset_url')) {
            config(['app.asset_url' => '/']);
        }

        if (! in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1'], true)) {
            URL::forceScheme('https');
        }
    }
}
