<?php

namespace App\Filament\Resources\TelegramAlertSettingResource\Pages;

use App\Filament\Resources\TelegramAlertSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTelegramAlertSettings extends ListRecords
{
    protected static string $resource = TelegramAlertSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
