<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Payment;
use App\Models\TiffinContainer;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperationsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $todayOrders = Order::whereDate('created_at', today())->count();
        $yesterdayOrders = Order::whereDate('created_at', today()->subDay())->count();
        $orderTrend = $todayOrders - $yesterdayOrders;
        $verifiedRevenue = Payment::where('status', 'verified')->sum('amount_cents') / 100;
        $pendingPayments = Order::whereIn('payment_status', ['unpaid', 'partially_paid'])->count();
        $routeReadyOrders = Order::whereIn('status', ['confirmed', 'active'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->count();

        return [
            Stat::make('Order hari ini', $todayOrders)
                ->description(($orderTrend >= 0 ? '+' : '').$orderTrend.' berbanding semalam')
                ->descriptionIcon('heroicon-o-arrow-trending-up')
                ->icon('heroicon-o-shopping-bag')
                ->color('primary'),
            Stat::make('Menunggu payment', $pendingPayments)
                ->description('Unpaid / partially paid')
                ->descriptionIcon('heroicon-o-exclamation-circle')
                ->icon('heroicon-o-banknotes')
                ->color($pendingPayments > 0 ? 'warning' : 'success'),
            Stat::make('Verified revenue', 'RM'.number_format($verifiedRevenue, 2))
                ->description('Jumlah bayaran disahkan')
                ->icon('heroicon-o-check-badge')
                ->color('success'),
            Stat::make('Delivery stops', $routeReadyOrders)
                ->description(TiffinContainer::where('status', 'checked_out')->count().' tiffin keluar')
                ->descriptionIcon('heroicon-o-map-pin')
                ->icon('heroicon-o-truck')
                ->color('info'),
        ];
    }
}
