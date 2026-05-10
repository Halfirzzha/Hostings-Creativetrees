<?php

use App\Http\Controllers\MidtransPaymentController;
use App\Http\Controllers\MidtransWebhookController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// ── Midtrans Webhook (CSRF dikecualikan, rate limit ketat) ─────────────────
Route::post('/api/midtrans/webhook', MidtransWebhookController::class)
    ->withoutMiddleware(VerifyCsrfToken::class)
    ->middleware('throttle:60,1')
    ->name('midtrans.webhook');

// ── Payment Flow (authenticated) ───────────────────────────────────────────
Route::middleware(['auth', 'throttle:10,1'])->group(function () {
    Route::get('/api/midtrans/orders/{order}/pay', [MidtransPaymentController::class, 'payRedirect'])
        ->name('midtrans.orders.pay');

    Route::post('/api/midtrans/orders/{order}/snap-token', [MidtransPaymentController::class, 'snapToken'])
        ->name('midtrans.orders.snap-token');
});

// ── Payment Redirect Callbacks (public, rate limit sedang) ─────────────────
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/payment/finish', [MidtransPaymentController::class, 'finish'])->name('payment.finish');
    Route::get('/payment/unfinish', [MidtransPaymentController::class, 'unfinish'])->name('payment.unfinish');
    Route::get('/payment/error', [MidtransPaymentController::class, 'error'])->name('payment.error');
});
