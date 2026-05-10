<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MidtransPaymentController extends Controller
{
    public function payRedirect(Order $order, MidtransService $midtrans): RedirectResponse
    {
        $snap        = $midtrans->createSnapTransaction($order);
        $redirectUrl = (string) ($snap['redirect_url'] ?? '');

        if ($redirectUrl === '') {
            abort(500, 'Redirect URL Midtrans tidak tersedia.');
        }

        $this->recordInitialTransaction($order, $snap);
        $order->update(['status' => Order::STATUS_PENDING]);

        return redirect()->away($redirectUrl);
    }

    public function snapToken(Order $order, MidtransService $midtrans): JsonResponse
    {
        $snap = $midtrans->createSnapTransaction($order);

        $this->recordInitialTransaction($order, $snap);
        $order->update(['status' => Order::STATUS_PENDING]);

        return response()->json([
            'token'        => $snap['token'],
            'redirect_url' => $snap['redirect_url'] ?? null,
        ]);
    }

    public function finish(Request $request): JsonResponse
    {
        return response()->json([
            'status'  => 'finish',
            'message' => 'Pembayaran selesai diproses. Mohon tunggu konfirmasi webhook.',
            'data'    => $request->query(),
        ]);
    }

    public function unfinish(Request $request): JsonResponse
    {
        return response()->json([
            'status'  => 'unfinish',
            'message' => 'Pembayaran belum selesai. Anda dapat melanjutkan pembayaran.',
            'data'    => $request->query(),
        ]);
    }

    public function error(Request $request): JsonResponse
    {
        return response()->json([
            'status'  => 'error',
            'message' => 'Terjadi kesalahan saat proses pembayaran.',
            'data'    => $request->query(),
        ], 422);
    }

    private function recordInitialTransaction(Order $order, array $snap): void
    {
        PaymentTransaction::query()->updateOrCreate(
            [
                'order_id'           => $order->id,
                'provider'           => 'midtrans',
                'provider_reference' => $snap['token'] ?? $order->order_number,
            ],
            [
                'external_order_id'  => $order->order_number,
                'transaction_status' => 'pending',
                'gross_amount'       => $order->total_amount,
                'payload'            => $snap,
                'last_response'      => $snap,
            ]
        );
    }
}
