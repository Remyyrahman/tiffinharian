<?php

namespace App\Filament\Resources\MenuDayResource\Pages;

use App\Filament\Resources\MenuDayResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMenuDays extends ListRecords
{
    protected static string $resource = MenuDayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
