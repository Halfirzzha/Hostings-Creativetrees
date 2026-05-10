<?php

namespace App\Filament\Resources\PaymentRefundResource\Pages;

use App\Filament\Resources\PaymentRefundResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePaymentRefund extends CreateRecord
{
    protected static string $resource = PaymentRefundResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
