<?php

namespace App\Filament\Resources\TelegramAlertSettingResource\Pages;

use App\Filament\Resources\TelegramAlertSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTelegramAlertSetting extends EditRecord
{
    protected static string $resource = TelegramAlertSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
