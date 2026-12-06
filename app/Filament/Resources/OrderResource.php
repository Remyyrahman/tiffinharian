<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Enums\ActionsPosition;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        $moneyInput = function (string $field, string $label) {
            return Forms\Components\TextInput::make($field)
                ->label($label)
                ->required()
                ->numeric()
                ->minValue(0)
                ->prefix('RM')
                ->formatStateUsing(fn ($state) => filled($state) ? number_format($state / 100, 2, '.', '') : null)
                ->dehydrateStateUsing(fn ($state) => (int) round(((float) $state) * 100));
        };

        return $form->schema([
            Forms\Components\Section::make('Customer')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('order_number')->required()->maxLength(255)->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('customer_name')->required()->maxLength(255),
                    Forms\Components\TextInput::make('phone')->tel()->required()->maxLength(255),
                    Forms\Components\TextInput::make('google_maps_url')->url()->maxLength(255),
                    Forms\Components\TextInput::make('latitude')->numeric()->minValue(-90)->maxValue(90)->requiredWith('longitude'),
                    Forms\Components\TextInput::make('longitude')->numeric()->minValue(-180)->maxValue(180)->requiredWith('latitude'),
                    Forms\Components\Textarea::make('address')->required()->columnSpanFull(),
                ]),
            Forms\Components\Section::make('Subscription')
                ->columns(3)
                ->schema([
                    Forms\Components\Select::make('package_id')->relationship('package', 'name')->required()->searchable()->preload(),
                    Forms\Components\Select::make('delivery_zone_id')->relationship('deliveryZone', 'name')->searchable()->preload(),
                    Forms\Components\Select::make('meal_shift')->options(['lunch' => 'Lunch', 'dinner' => 'Dinner'])->required(),
                    Forms\Components\DatePicker::make('start_date')->required(),
                    Forms\Components\DatePicker::make('end_date'),
                ]),
            Forms\Components\Section::make('Commercials')
                ->columns(3)
                ->schema([
                    $moneyInput('subtotal_cents', 'Subtotal (RM)'),
                    $moneyInput('delivery_fee_cents', 'Delivery fee (RM)'),
                    $moneyInput('total_cents', 'Total (RM)'),
                    Forms\Components\Select::make('status')->options([
                        'pending' => 'Pending', 'confirmed' => 'Confirmed', 'active' => 'Active',
                        'completed' => 'Completed', 'cancelled' => 'Cancelled',
                    ])->required(),
                    Forms\Components\Select::make('payment_status')->options([
                        'unpaid' => 'Unpaid', 'partially_paid' => 'Partially paid', 'paid' => 'Paid', 'refunded' => 'Refunded',
                    ])->required(),
                    Forms\Components\Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('customer_name')->searchable(),
                Tables\Columns\TextColumn::make('package.name')->sortable(),
                Tables\Columns\TextColumn::make('deliveryZone.name')->sortable(),
                Tables\Columns\TextColumn::make('meal_shift')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('start_date')->date()->sortable(),
                Tables\Columns\TextColumn::make('total_cents')->label('Total')->money('MYR', divideBy: 100)->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()->colors([
                    'warning' => 'pending', 'info' => 'confirmed', 'success' => ['active', 'completed'], 'danger' => 'cancelled',
                ]),
                Tables\Columns\TextColumn::make('payment_status')->badge()->colors([
                    'danger' => 'unpaid', 'warning' => 'partially_paid', 'success' => 'paid', 'gray' => 'refunded',
                ]),
                Tables\Columns\IconColumn::make('latitude')->label('GPS')->boolean(fn ($state) => filled($state)),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'confirmed' => 'Confirmed',
                    'active' => 'Active',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled',
                ]),
                Tables\Filters\SelectFilter::make('payment_status')->options([
                    'unpaid' => 'Unpaid',
                    'partially_paid' => 'Partially paid',
                    'paid' => 'Paid',
                    'refunded' => 'Refunded',
                ]),
                Tables\Filters\SelectFilter::make('meal_shift')->options([
                    'lunch' => 'Lunch',
                    'dinner' => 'Dinner',
                ]),
            ])
            ->actions([
                Tables\Actions\Action::make('confirm')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record) => $record->status === 'pending')
                    ->action(function (Order $record): void {
                        $record->update(['status' => 'confirmed']);

                        Notification::make()
                            ->title('Order confirmed')
                            ->body($record->order_number.' sedia untuk disusun dalam route delivery.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('markPaid')
                    ->label('Paid')
                    ->icon('heroicon-o-banknotes')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (Order $record) => $record->payment_status !== 'paid')
                    ->action(function (Order $record): void {
                        $record->update(['payment_status' => 'paid']);

                        Notification::make()
                            ->title('Payment marked as paid')
                            ->body($record->order_number.' telah ditandakan sebagai paid.')
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('whatsapp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(fn (Order $record) => self::whatsAppUrl($record))
                    ->visible(fn (Order $record) => self::whatsAppUrl($record) !== null)
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('map')
                    ->icon('heroicon-o-map-pin')
                    ->url(fn (Order $record) => $record->latitude && $record->longitude
                        ? 'https://www.google.com/maps?q='.$record->latitude.','.$record->longitude
                        : $record->google_maps_url)
                    ->visible(fn (Order $record) => filled($record->google_maps_url) || ($record->latitude && $record->longitude))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
            ])
            ->actionsPosition(ActionsPosition::BeforeColumns)
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }

    private static function whatsAppUrl(Order $order): ?string
    {
        $digits = preg_replace('/\\D+/', '', $order->phone ?? '');

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = '60'.substr($digits, 1);
        }

        $message = "Hai {$order->customer_name}, ini Tiffin Harian berkenaan order {$order->order_number}.";

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }
}
