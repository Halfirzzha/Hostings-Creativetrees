<?php

namespace App\Filament\Resources\ProvisioningJobResource\Pages;

use App\Filament\Resources\ProvisioningJobResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProvisioningJob extends EditRecord
{
    protected static string $resource = ProvisioningJobResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
            Actions\ForceDeleteAction::make(),
            Actions\RestoreAction::make(),
        ];
    }
}

