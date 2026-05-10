<?php

namespace App\Filament\Resources\ProvisioningJobResource\Pages;

use App\Filament\Resources\ProvisioningJobResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProvisioningJob extends CreateRecord
{
    protected static string $resource = ProvisioningJobResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['requested_by'] = auth()->id();

        return $data;
    }
}

