<?php

namespace App\Filament\Resources\TiffinContainerResource\Pages;

use App\Filament\Resources\TiffinContainerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTiffinContainer extends EditRecord
{
    protected static string $resource = TiffinContainerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
