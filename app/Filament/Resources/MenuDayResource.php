<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MenuDayResource\Pages;
use App\Models\MenuDay;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MenuDayResource extends Resource
{
    protected static ?string $model = MenuDay::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Service day')
                ->columns(2)
                ->schema([
                    Forms\Components\DatePicker::make('service_date')->required()->unique(ignoreRecord: true),
                    Forms\Components\Toggle::make('is_closed')->required(),
                    Forms\Components\TextInput::make('main_dish')->maxLength(255),
                    Forms\Components\TextInput::make('side_dish')->maxLength(255),
                    Forms\Components\TextInput::make('vegetable_dish')->maxLength(255),
                    Forms\Components\TextInput::make('dessert')->maxLength(255),
                    Forms\Components\Textarea::make('notes')->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('service_date')->date('d M Y')->sortable(),
                Tables\Columns\TextColumn::make('main_dish')->searchable()->weight('bold'),
                Tables\Columns\TextColumn::make('vegetable_dish')->searchable(),
                Tables\Columns\TextColumn::make('dessert')->searchable(),
                Tables\Columns\IconColumn::make('is_closed')->boolean(),
            ])
            ->defaultSort('service_date')
            ->actions([Tables\Actions\EditAction::make()])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMenuDays::route('/'),
            'create' => Pages\CreateMenuDay::route('/create'),
            'edit' => Pages\EditMenuDay::route('/{record}/edit'),
        ];
    }
}
