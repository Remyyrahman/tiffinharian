<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TiffinContainerResource\Pages;
use App\Models\TiffinContainer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TiffinContainerResource extends Resource
{
    protected static ?string $model = TiffinContainer::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Container')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('code')->required()->maxLength(255)->unique(ignoreRecord: true),
                    Forms\Components\Select::make('current_order_id')->relationship('currentOrder', 'order_number')->searchable()->preload(),
                    Forms\Components\Select::make('status')->options([
                        'available' => 'Available', 'checked_out' => 'Checked out', 'returned' => 'Returned',
                        'cleaning' => 'Cleaning', 'damaged' => 'Damaged',
                    ])->required()->default('available'),
                    Forms\Components\TextInput::make('tier_count')->required()->numeric()->minValue(1)->default(3),
                    Forms\Components\Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('currentOrder.order_number')->label('Current order')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()->colors([
                    'success' => 'available', 'info' => 'checked_out', 'warning' => ['returned', 'cleaning'], 'danger' => 'damaged',
                ]),
                Tables\Columns\TextColumn::make('tier_count')->suffix(' tiers')->sortable(),
            ])
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTiffinContainers::route('/'),
            'create' => Pages\CreateTiffinContainer::route('/create'),
            'edit' => Pages\EditTiffinContainer::route('/{record}/edit'),
        ];
    }
}
