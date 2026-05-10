<?php

namespace App\Filament\Resources\WhmServerResource\Pages;

use App\Filament\Resources\WhmServerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListWhmServers extends ListRecords
{
    protected static string $resource = WhmServerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

