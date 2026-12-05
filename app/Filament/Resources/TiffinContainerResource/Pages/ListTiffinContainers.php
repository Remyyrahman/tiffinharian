<?php

namespace App\Filament\Resources\TiffinContainerResource\Pages;

use App\Filament\Resources\TiffinContainerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTiffinContainers extends ListRecords
{
    protected static string $resource = TiffinContainerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
