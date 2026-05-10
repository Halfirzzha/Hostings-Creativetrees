<?php

namespace App\Filament\Resources\MidtransSettingResource\Pages;

use App\Filament\Resources\MidtransSettingResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMidtransSettings extends ListRecords
{
    protected static string $resource = MidtransSettingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
