<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\TiffinContainer;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperationsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $verifiedRevenue = Payment::where('status', 'verified')->sum('amount_cents') / 100;

        return [
            Stat::make('Pending orders', Order::where('status', 'pending')->count())
                ->description('Menunggu pengesahan admin')
                ->icon('heroicon-o-shopping-bag'),
            Stat::make('Verified revenue', 'RM'.number_format($verifiedRevenue, 2))
                ->description('Jumlah bayaran disahkan')
                ->icon('heroicon-o-banknotes'),
            Stat::make('Active packages', Package::where('is_active', true)->count())
                ->description('Pakej sedang dijual')
                ->icon('heroicon-o-gift'),
            Stat::make('Tiffins out', TiffinContainer::where('status', 'checked_out')->count())
                ->description('Bekas bersama pelanggan')
                ->icon('heroicon-o-archive-box'),
        ];
    }
}
