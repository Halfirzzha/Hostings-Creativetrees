<?php

namespace App\Filament\Resources\PaymentRefundResource\Pages;

use App\Filament\Resources\PaymentRefundResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPaymentRefund extends EditRecord
{
    protected static string $resource = PaymentRefundResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
