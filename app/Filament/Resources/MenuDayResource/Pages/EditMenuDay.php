<?php

namespace App\Filament\Resources\MenuDayResource\Pages;

use App\Filament\Resources\MenuDayResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMenuDay extends EditRecord
{
    protected static string $resource = MenuDayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
