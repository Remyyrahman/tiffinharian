<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestOrders extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Order terkini')
            ->description('Pantau order baharu, status payment dan akses pantas ke rekod customer.')
            ->query(
                Order::query()
                    ->with(['package', 'deliveryZone'])
                    ->latest()
                    ->limit(8)
            )
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('Order')
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Pelanggan')
                    ->description(fn (Order $record): string => $record->phone)
                    ->searchable(),
                Tables\Columns\TextColumn::make('package.name')
                    ->label('Pakej'),
                Tables\Columns\TextColumn::make('deliveryZone.name')
                    ->label('Zon')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('meal_shift')
                    ->label('Shift')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('total_cents')
                    ->label('Total')
                    ->money('MYR', divideBy: 100),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'warning' => 'pending',
                        'info' => 'confirmed',
                        'success' => ['active', 'completed'],
                        'danger' => 'cancelled',
                    ]),
                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->colors([
                        'danger' => 'unpaid',
                        'warning' => 'partially_paid',
                        'success' => 'paid',
                        'gray' => 'refunded',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('manage')
                    ->label('Manage')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Order $record): string => OrderResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
