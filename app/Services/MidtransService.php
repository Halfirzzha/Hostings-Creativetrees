<?php

namespace App\Services;

use App\Models\MidtransSetting;
use App\Models\Order;
use App\Models\PaymentTransaction;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    protected HttpFactory $http;

    public function __construct(?HttpFactory $http = null)
    {
        $this->http = $http ?? Http::getFacadeRoot();
    }

    public function getActiveSetting(): MidtransSetting
    {
        $setting = MidtransSetting::query()
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if (! $setting) {
            throw new RuntimeException('Midtrans setting aktif tidak ditemukan.');
        }

        return $setting;
    }

    public function getBaseUrl(MidtransSetting $setting): string
    {
        return $setting->environment === 'production'
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    public function createSnapTransaction(Order $order): array
    {
        $setting   = $this->getActiveSetting();
        $serverKey = $setting->current_server_key;

        if (blank($serverKey)) {
            throw new RuntimeException('Server key Midtrans belum diatur.');
        }

        $payload = [
            'transaction_details' => [
                'order_id'     => $order->order_number,
                'gross_amount' => (int) round((float) $order->total_amount),
            ],
            'customer_details' => [
                'first_name' => $order->user?->name ?? 'Customer',
                'email'      => $order->user?->email,
                'phone'      => $order->user?->number_phone,
            ],
            'item_details' => [
                [
                    'id'       => $order->id,
                    'price'    => (int) round((float) $order->total_amount),
                    'quantity' => 1,
                    'name'     => $order->item_name,
                ],
            ],
            'callbacks' => [
                'finish' => $setting->finish_url ?: url('/payment/finish'),
            ],
        ];

        $response = $this->request($setting, '/snap/v1/transactions', $payload);
        $json     = $response->json();

        if (! is_array($json) || empty($json['token'])) {
            throw new RuntimeException('Gagal membuat Snap transaction Midtrans.');
        }

        return $json;
    }

    public function fetchTransactionStatus(string $orderNumber): array
    {
        $setting   = $this->getActiveSetting();
        $serverKey = $setting->current_server_key;

        if (blank($serverKey)) {
            throw new RuntimeException('Server key Midtrans belum diatur.');
        }

        $url      = $this->getBaseUrl($setting) . '/v2/' . $orderNumber . '/status';
        $response = $this->http
            ->acceptJson()
            ->withBasicAuth((string) $serverKey, '')
            ->get($url);

        if ($response->status() === 404) {
            throw new RuntimeException(
                "Transaksi Midtrans untuk order {$orderNumber} tidak ditemukan.",
                404
            );
        }

        return (array) $response->throw()->json();
    }

    public function findTransactionStatus(string $orderNumber): ?array
    {
        try {
            return $this->fetchTransactionStatus($orderNumber);
        } catch (RuntimeException $e) {
            if ($e->getCode() === 404) {
                return null;
            }

            throw $e;
        }
    }

    public function syncOrderStatus(Order $order): array
    {
        $payload           = $this->fetchTransactionStatus($order->order_number);
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus       = (string) ($payload['fraud_status'] ?? '');
        $mappedStatus      = $this->mapOrderStatus($transactionStatus, $fraudStatus);

        PaymentTransaction::query()->updateOrCreate(
            [
                'order_id'           => $order->id,
                'provider'           => 'midtrans',
                'provider_reference' => $payload['transaction_id'] ?? $payload['order_id'] ?? $order->order_number,
            ],
            [
                'external_order_id'  => $payload['order_id'] ?? $order->order_number,
                'transaction_id'     => $payload['transaction_id'] ?? null,
                'payment_type'       => $payload['payment_type'] ?? null,
                'issuer'             => $payload['issuer'] ?? null,
                'fraud_status'       => $fraudStatus ?: null,
                'transaction_status' => $transactionStatus ?: null,
                'gross_amount'       => $payload['gross_amount'] ?? $order->total_amount,
                'settlement_amount'  => $payload['settlement_amount'] ?? ($payload['gross_amount'] ?? $order->total_amount),
                'transaction_time'   => $payload['transaction_time'] ?? null,
                'settlement_time'    => $payload['settlement_time'] ?? null,
                'expiry_time'        => $payload['expiry_time'] ?? null,
                'va_numbers'         => $payload['va_numbers'] ?? null,
                'payload'            => $payload,
                'last_response'      => $payload,
            ]
        );

        $irreversibleDowngrade = $order->isPaid() && ! in_array($mappedStatus, [
            Order::STATUS_PAID,
            Order::STATUS_REFUNDED,
            Order::STATUS_PARTIALLY_REFUNDED,
        ], true);

        if ($irreversibleDowngrade) {
            return [
                'order_status'       => $order->status,
                'transaction_status' => $transactionStatus,
                'payload'            => $payload,
                'skipped'            => true,
                'reason'             => 'Order sudah lunas; status tidak di-downgrade.',
            ];
        }

        $order->status = $mappedStatus;

        if ($mappedStatus === Order::STATUS_PAID && ! $order->paid_at) {
            $order->paid_at = now();
        }

        $order->save();

        return [
            'order_status'       => $order->status,
            'transaction_status' => $transactionStatus,
            'payload'            => $payload,
            'skipped'            => false,
        ];
    }

    public function testConnection(): array
    {
        $setting   = $this->getActiveSetting();
        $serverKey = $setting->current_server_key;

        if (blank($serverKey)) {
            throw new RuntimeException('Server key Midtrans belum diatur.');
        }

        $randomOrderId = 'HEALTH-CHECK-' . now()->timestamp;
        $url           = $this->getBaseUrl($setting) . '/v2/' . $randomOrderId . '/status';

        $response = $this->http
            ->acceptJson()
            ->withBasicAuth((string) $serverKey, '')
            ->get($url);

        $payload = $response->json();

        // HTTP 404 "transaction doesn't exist" confirms auth + endpoint are reachable.
        $ok = in_array($response->status(), [200, 404], true);

        return [
            'ok'     => $ok,
            'status' => $response->status(),
            'data'   => $payload,
        ];
    }

    public function request(MidtransSetting $setting, string $path, array $payload): Response
    {
        $serverKey = $setting->current_server_key;

        if (blank($serverKey)) {
            throw new RuntimeException('Server key Midtrans kosong.');
        }

        return $this->http
            ->acceptJson()
            ->withBasicAuth((string) $serverKey, '')
            ->post($this->getBaseUrl($setting) . $path, $payload)
            ->throw();
    }

    public function isValidSignature(array $payload, MidtransSetting $setting): bool
    {
        $signature   = (string) ($payload['signature_key'] ?? '');
        $orderId     = (string) ($payload['order_id'] ?? '');
        $statusCode  = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $serverKey   = $setting->current_server_key;

        if ($signature === '' || $orderId === '' || $statusCode === '' || $grossAmount === '' || blank($serverKey)) {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        return hash_equals($expected, $signature);
    }

    public function mapOrderStatus(string $transactionStatus, string $fraudStatus): string
    {
        return match ($transactionStatus) {
            'capture'        => $fraudStatus === 'challenge' ? Order::STATUS_PENDING : Order::STATUS_PAID,
            'settlement'     => Order::STATUS_PAID,
            'pending'        => Order::STATUS_PENDING,
            'deny'           => Order::STATUS_FAILED,
            'cancel'         => Order::STATUS_CANCELLED,
            'expire'         => Order::STATUS_EXPIRED,
            'failure'        => Order::STATUS_FAILED,
            'refund'         => Order::STATUS_REFUNDED,
            'partial_refund' => Order::STATUS_PARTIALLY_REFUNDED,
            default          => Order::STATUS_PENDING,
        };
    }
}
