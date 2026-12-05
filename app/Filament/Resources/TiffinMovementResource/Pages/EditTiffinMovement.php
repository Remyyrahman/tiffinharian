<?php

namespace App\Filament\Resources\TiffinMovementResource\Pages;

use App\Filament\Resources\TiffinMovementResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTiffinMovement extends EditRecord
{
    protected static string $resource = TiffinMovementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
