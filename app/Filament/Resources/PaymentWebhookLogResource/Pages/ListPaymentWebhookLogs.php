<?php

namespace App\Filament\Resources\PaymentWebhookLogResource\Pages;

use App\Filament\Resources\PaymentWebhookLogResource;
use Filament\Resources\Pages\ListRecords;

class ListPaymentWebhookLogs extends ListRecords
{
    protected static string $resource = PaymentWebhookLogResource::class;
}
