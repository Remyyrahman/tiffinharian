<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\OperationsOverview;
use App\Models\Order;
use App\Models\TiffinContainer;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Operations dashboard';

    protected static string $view = 'filament.pages.dashboard';

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function getWidgets(): array
    {
        return [
            OperationsOverview::class,
            LatestOrders::class,
        ];
    }

    public function getColumns(): int|string|array
    {
        return [
            'sm' => 1,
            'xl' => 2,
        ];
    }

    public function greeting(): string
    {
        $hour = now()->hour;

        return match (true) {
            $hour < 12 => 'Selamat pagi',
            $hour < 18 => 'Selamat petang',
            default => 'Selamat malam',
        };
    }

    public function pendingOrdersCount(): int
    {
        return Order::where('status', 'pending')->count();
    }

    public function routeReadyOrdersCount(): int
    {
        return Order::whereIn('status', ['confirmed', 'active'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->count();
    }

    public function tiffinsOutCount(): int
    {
        return TiffinContainer::where('status', 'checked_out')->count();
    }
}
