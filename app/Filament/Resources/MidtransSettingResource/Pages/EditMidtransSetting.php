<?php

namespace App\Filament\Resources\MidtransSettingResource\Pages;

use App\Filament\Resources\MidtransSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMidtransSetting extends EditRecord
{
    protected static string $resource = MidtransSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
