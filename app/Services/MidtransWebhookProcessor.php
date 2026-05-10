<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\PaymentWebhookLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MidtransWebhookProcessor
{
    public function __construct(
        protected MidtransService $midtrans,
        protected TelegramAlertService $telegram,
    ) {}

    public function process(array $payload, array $headers = []): array
    {
        $setting          = $this->midtrans->getActiveSetting();
        $isValidSignature = $this->midtrans->isValidSignature($payload, $setting);

        $log = PaymentWebhookLog::query()->create([
            'provider'           => 'midtrans',
            'event_type'         => $payload['transaction_status'] ?? null,
            'provider_reference' => $payload['transaction_id'] ?? ($payload['order_id'] ?? null),
            'signature_key'      => $payload['signature_key'] ?? null,
            'is_signature_valid' => $isValidSignature,
            'processing_status'  => 'pending',
            'headers'            => $headers,
            'payload'            => $payload,
        ]);

        if (! $isValidSignature) {
            $log->update([
                'processing_status' => 'failed',
                'error_message'     => 'Invalid Midtrans signature.',
                'processed_at'      => now(),
            ]);

            $this->sendFailureAlert('Invalid Midtrans signature', $payload);

            return ['ok' => false, 'code' => 403, 'message' => 'invalid signature'];
        }

        $orderNumber = (string) ($payload['order_id'] ?? '');
        $order       = Order::query()->where('order_number', $orderNumber)->first();

        if (! $order) {
            $log->update([
                'processing_status' => 'failed',
                'error_message'     => "Order not found: {$orderNumber}",
                'processed_at'      => now(),
            ]);

            $this->sendFailureAlert("Order not found: {$orderNumber}", $payload);

            return ['ok' => false, 'code' => 404, 'message' => 'order not found'];
        }

        DB::transaction(function () use ($payload, $order, $log): void {
            $transaction = PaymentTransaction::query()->firstOrNew([
                'order_id'           => $order->id,
                'provider'           => 'midtrans',
                'provider_reference' => $payload['transaction_id'] ?? $payload['order_id'] ?? null,
            ]);

            $transaction->fill([
                'external_order_id'  => $payload['order_id'] ?? $order->order_number,
                'transaction_id'     => $payload['transaction_id'] ?? null,
                'payment_type'       => $payload['payment_type'] ?? null,
                'channel'            => $payload['channel_response_code'] ?? null,
                'issuer'             => $payload['issuer'] ?? null,
                'fraud_status'       => $payload['fraud_status'] ?? null,
                'transaction_status' => $payload['transaction_status'] ?? null,
                'gross_amount'       => $payload['gross_amount'] ?? 0,
                'settlement_amount'  => $payload['settlement_amount'] ?? ($payload['gross_amount'] ?? 0),
                'transaction_time'   => $this->parseDate($payload['transaction_time'] ?? null),
                'settlement_time'    => $this->parseDate($payload['settlement_time'] ?? null),
                'expiry_time'        => $this->parseDate($payload['expiry_time'] ?? null),
                'va_numbers'         => $payload['va_numbers'] ?? null,
                'payload'            => $payload,
                'last_response'      => $payload,
            ])->save();

            $mappedStatus = $this->midtrans->mapOrderStatus(
                (string) ($payload['transaction_status'] ?? ''),
                (string) ($payload['fraud_status'] ?? '')
            );

            $irreversibleDowngrade = $order->isPaid() && ! in_array($mappedStatus, [
                Order::STATUS_PAID,
                Order::STATUS_REFUNDED,
                Order::STATUS_PARTIALLY_REFUNDED,
            ], true);

            if (! $irreversibleDowngrade) {
                $order->status = $mappedStatus;

                if ($mappedStatus === Order::STATUS_PAID && ! $order->paid_at) {
                    $order->paid_at = now();
                }

                $order->save();
            }

            $log->update([
                'processing_status' => 'processed',
                'processed_at'      => now(),
            ]);
        });

        return ['ok' => true, 'code' => 200, 'message' => 'ok'];
    }

    protected function sendFailureAlert(string $reason, array $payload): void
    {
        $orderId = (string) ($payload['order_id'] ?? '-');
        $trxId   = (string) ($payload['transaction_id'] ?? '-');

        $message = implode("\n", [
            "Reason: {$reason}",
            "Order: {$orderId}",
            "Transaction: {$trxId}",
        ]);

        $this->telegram->send($message, 'MIDTRANS WEBHOOK FAILED');
    }

    protected function parseDate(?string $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        return Carbon::parse($value);
    }
}
