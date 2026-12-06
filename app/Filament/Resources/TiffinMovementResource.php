<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TiffinMovementResource\Pages;
use App\Models\TiffinMovement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TiffinMovementResource extends Resource
{
    protected static ?string $model = TiffinMovement::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Movement')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('tiffin_container_id')->relationship('container', 'code')->required()->searchable()->preload(),
                    Forms\Components\Select::make('order_id')->relationship('order', 'order_number')->searchable()->preload(),
                    Forms\Components\Select::make('action')->options([
                        'checked_out' => 'Checked out', 'returned' => 'Returned', 'cleaned' => 'Cleaned', 'damaged' => 'Damaged',
                    ])->required(),
                    Forms\Components\DateTimePicker::make('moved_at')->required(),
                    Forms\Components\Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('container.code')->label('Container')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('order.order_number')->label('Order')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('action')->badge()->colors([
                    'info' => 'checked_out', 'warning' => 'returned', 'success' => 'cleaned', 'danger' => 'damaged',
                ]),
                Tables\Columns\TextColumn::make('moved_at')->dateTime()->sortable(),
            ])
            ->defaultSort('moved_at', 'desc')
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTiffinMovements::route('/'),
            'create' => Pages\CreateTiffinMovement::route('/create'),
            'edit' => Pages\EditTiffinMovement::route('/{record}/edit'),
        ];
    }
}
