<?php

namespace App\Filament\Resources\ProvisioningJobResource\Pages;

use App\Filament\Resources\ProvisioningJobResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListProvisioningJobs extends ListRecords
{
    protected static string $resource = ProvisioningJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

