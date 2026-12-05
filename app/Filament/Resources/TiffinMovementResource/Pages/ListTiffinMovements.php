<?php

namespace App\Filament\Resources\TiffinMovementResource\Pages;

use App\Filament\Resources\TiffinMovementResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTiffinMovements extends ListRecords
{
    protected static string $resource = TiffinMovementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
