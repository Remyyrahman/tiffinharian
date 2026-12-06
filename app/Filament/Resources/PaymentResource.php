<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Payment')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('order_id')->relationship('order', 'order_number')->required()->searchable()->preload(),
                    Forms\Components\TextInput::make('amount_cents')
                        ->label('Amount (RM)')
                        ->required()
                        ->numeric()
                        ->minValue(0)
                        ->prefix('RM')
                        ->formatStateUsing(fn ($state) => filled($state) ? number_format($state / 100, 2, '.', '') : null)
                        ->dehydrateStateUsing(fn ($state) => (int) round(((float) $state) * 100)),
                    Forms\Components\Select::make('method')->options([
                        'bank_transfer' => 'Bank transfer', 'duitnow' => 'DuitNow', 'cash' => 'Cash',
                    ])->required(),
                    Forms\Components\TextInput::make('reference')->maxLength(255),
                    Forms\Components\Select::make('status')->options([
                        'pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected',
                    ])->required(),
                    Forms\Components\DateTimePicker::make('paid_at'),
                    Forms\Components\Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order.order_number')->label('Order')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('amount_cents')->label('Amount')->money('MYR', divideBy: 100)->sortable(),
                Tables\Columns\TextColumn::make('method')->badge()->color('gray'),
                Tables\Columns\TextColumn::make('reference')->searchable(),
                Tables\Columns\TextColumn::make('status')->badge()->colors([
                    'warning' => 'pending', 'success' => 'verified', 'danger' => 'rejected',
                ]),
                Tables\Columns\TextColumn::make('paid_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
            'edit' => Pages\EditPayment::route('/{record}/edit'),
        ];
    }
}
