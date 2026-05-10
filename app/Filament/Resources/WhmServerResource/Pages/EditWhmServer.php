<?php

namespace App\Filament\Resources\WhmServerResource\Pages;

use App\Filament\Resources\WhmServerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWhmServer extends EditRecord
{
    protected static string $resource = WhmServerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
}

