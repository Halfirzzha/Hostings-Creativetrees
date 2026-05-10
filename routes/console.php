<?php

use App\Models\Hosting;
use App\Models\MidtransSetting;
use App\Models\Order;
use App\Models\PaymentWebhookLog;
use App\Models\ProvisioningJob;
use App\Models\TelegramAlertSetting;
use App\Models\WhmServer;
use App\Services\MidtransService;
use App\Services\MidtransWebhookProcessor;
use App\Services\TelegramAlertService;
use App\Services\WhmApiService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// ---------------------------------------------------------------------------
// Midtrans: Retry failed webhooks
// ---------------------------------------------------------------------------

Artisan::command('midtrans:retry-failed-webhooks {--limit=50 : Maximum records to process}', function () {
    $limit = (int) $this->option('limit');

    $failedLogs = PaymentWebhookLog::query()
        ->where('provider', 'midtrans')
        ->where('processing_status', 'failed')
        ->orderBy('id')
        ->limit($limit)
        ->get();

    if ($failedLogs->isEmpty()) {
        $this->info('No failed Midtrans webhooks to retry.');

        return 0;
    }

    $this->info("Found {$failedLogs->count()} failed webhooks. Retrying...");

    $processor = app(MidtransWebhookProcessor::class);
    $ok        = 0;
    $failed    = 0;

    foreach ($failedLogs as $log) {
        $result = $processor->process((array) ($log->payload ?? []), (array) ($log->headers ?? []));

        if ($result['ok']) {
            $ok++;
        } else {
            $failed++;
        }
    }

    $this->info("Retry selesai. success={$ok}, failed={$failed}");

    return 0;
})->purpose('Retry failed Midtrans webhook logs');

Schedule::command('midtrans:retry-failed-webhooks --limit=100')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// ---------------------------------------------------------------------------
// Midtrans: Sync pending orders
// ---------------------------------------------------------------------------

Artisan::command('midtrans:sync-pending-orders {--limit=100 : Maximum orders to sync}', function () {
    $limit = (int) $this->option('limit');

    $orders = Order::query()
        ->where('status', Order::STATUS_PENDING)
        ->orderBy('id')
        ->limit($limit)
        ->get();

    if ($orders->isEmpty()) {
        $this->info('No pending orders to sync.');

        return 0;
    }

    $this->info("Found {$orders->count()} pending orders. Syncing...");

    $service = app(MidtransService::class);
    $synced  = 0;
    $failed  = 0;

    foreach ($orders as $order) {
        try {
            $service->syncOrderStatus($order);
            $synced++;
        } catch (Throwable $e) {
            $this->warn("Order {$order->order_number}: {$e->getMessage()}");
            $failed++;
        }
    }

    $this->info("Sync selesai. synced={$synced}, failed={$failed}");

    return 0;
})->purpose('Sync pending orders status from Midtrans API');

Schedule::command('midtrans:sync-pending-orders --limit=200')
    ->everyFiveMinutes()
    ->withoutOverlapping();

// ---------------------------------------------------------------------------
// Midtrans: Reconcile orders
// ---------------------------------------------------------------------------

Artisan::command(
    'midtrans:reconcile-orders {--limit=500 : Maximum orders to reconcile} {--mark-orphan=expired : Status for orphan orders (expired|failed|cancelled)}',
    function () {
        $limit       = (int) $this->option('limit');
        $markOrphan  = (string) $this->option('mark-orphan');
        $allowedOrphan = ['expired', 'failed', 'cancelled'];

        if (! in_array($markOrphan, $allowedOrphan, true)) {
            $this->error('--mark-orphan harus salah satu: ' . implode(', ', $allowedOrphan));

            return 1;
        }

        $orders = Order::query()
            ->whereIn('status', [
                Order::STATUS_DRAFT,
                Order::STATUS_PENDING,
                Order::STATUS_FAILED,
                Order::STATUS_EXPIRED,
                Order::STATUS_CANCELLED,
            ])
            ->latest('id')
            ->limit($limit)
            ->get();

        if ($orders->isEmpty()) {
            $this->info('No orders to reconcile.');

            return 0;
        }

        $this->info("Reconciling {$orders->count()} orders...");

        $service  = app(MidtransService::class);
        $synced   = 0;
        $orphaned = 0;
        $errors   = 0;

        foreach ($orders as $order) {
            try {
                $payload = $service->findTransactionStatus($order->order_number);

                if ($payload === null) {
                    if (in_array($order->status, [Order::STATUS_DRAFT, Order::STATUS_PENDING], true)) {
                        $note = 'Auto reconcile: transaction not found in Midtrans (' . now()->toDateTimeString() . ').';
                        $order->update([
                            'status' => $markOrphan,
                            'notes'  => trim(($order->notes ? $order->notes . "\n" : '') . $note),
                        ]);
                        $orphaned++;
                    }

                    continue;
                }

                $service->syncOrderStatus($order);
                $synced++;
            } catch (Throwable $e) {
                $this->warn("Order {$order->order_number}: {$e->getMessage()}");
                $errors++;
            }
        }

        $summary = "Reconcile selesai. synced={$synced}, orphaned={$orphaned}, errors={$errors}";
        $this->info($summary);

        app(TelegramAlertService::class)->send($summary, 'MIDTRANS RECONCILE');

        return 0;
    }
)->purpose('Reconcile local order statuses against Midtrans and mark orphan orders');

Schedule::command('midtrans:reconcile-orders --limit=500 --mark-orphan=expired')
    ->everyThirtyMinutes()
    ->withoutOverlapping();

// ---------------------------------------------------------------------------
// System: Go-live health check
// ---------------------------------------------------------------------------

Artisan::command('system:go-live-check', function () {
    $this->info('Running go-live checks...');

    $overallOk = true;

    // Midtrans check
    try {
        $midtrans       = app(MidtransService::class);
        $midtransResult = $midtrans->testConnection();
        $midtransOk     = $midtransResult['ok'];

        $this->line(sprintf(
            'Midtrans API: HTTP %d [%s]',
            $midtransResult['status'],
            $midtransOk ? 'OK' : 'FAIL'
        ));

        if (! $midtransOk) {
            $overallOk = false;
        }
    } catch (Throwable $e) {
        $this->error('Midtrans API: FAIL — ' . $e->getMessage());
        $overallOk = false;
    }

    // WHM check
    $server = WhmServer::query()->where('status', 'active')->latest('id')->first();

    if (! $server) {
        $this->error('WHM: FAIL — no active WHM server found.');
        $overallOk = false;
    } else {
        try {
            $whm       = app(WhmApiService::class);
            $whmResult = $whm->testConnection($server);
            $whmOk     = $whmResult['ok'];

            $this->line(sprintf(
                'WHM API: HTTP %d [%s] host=%s',
                $whmResult['status'],
                $whmOk ? 'OK' : 'FAIL',
                $server->host
            ));

            if (! $whmOk) {
                $overallOk = false;
            }
        } catch (Throwable $e) {
            $this->error('WHM API: FAIL — ' . $e->getMessage());
            $overallOk = false;
        }
    }

    // Midtrans notification URL check
    $activeSetting      = MidtransSetting::query()->where('is_active', true)->latest('id')->first();
    $notificationUrl    = $activeSetting?->notification_url;

    if (blank($notificationUrl)) {
        $this->error('Midtrans notification_url: FAIL — kosong atau belum diisi.');
        $overallOk = false;
    } else {
        $this->line("Midtrans notification_url: OK — {$notificationUrl}");
    }

    if ($overallOk) {
        $this->info('GO-LIVE CHECK: PASSED');

        return 0;
    }

    $alertSetting = TelegramAlertSetting::query()->where('is_active', true)->latest('id')->first();

    if ($alertSetting && $alertSetting->alert_on_go_live_check_failed) {
        app(TelegramAlertService::class)->send(
            'GO-LIVE CHECK gagal. Periksa terminal dan dashboard monitoring.',
            'SYSTEM HEALTH'
        );
    }

    $this->error('GO-LIVE CHECK: FAILED');

    return 1;
})->purpose('Validate Midtrans + WHM connectivity and critical go-live settings');

// ---------------------------------------------------------------------------
// Midtrans: Production cutover
// ---------------------------------------------------------------------------

Artisan::command(
    'midtrans:cutover-production {--apply : Terapkan switch environment ke production}',
    function () {
        $this->info('Running Midtrans production cutover checklist...');

        $setting = MidtransSetting::query()->where('is_active', true)->latest('id')->first();

        if (! $setting) {
            $this->error('Tidak ada Midtrans setting aktif.');

            return 1;
        }

        $issues = [];

        if (blank($setting->production_server_key)) {
            $issues[] = 'production_server_key kosong';
        }

        if (blank($setting->production_client_key)) {
            $issues[] = 'production_client_key kosong';
        }

        if (blank($setting->production_merchant_id)) {
            $issues[] = 'production_merchant_id kosong';
        }

        if (blank($setting->notification_url)) {
            $issues[] = 'notification_url kosong';
        }

        if (blank($setting->finish_url) || blank($setting->unfinish_url) || blank($setting->error_url)) {
            $issues[] = 'redirect URL (finish/unfinish/error) belum lengkap';
        }

        if ($issues !== []) {
            $this->error('Checklist gagal:');

            foreach ($issues as $issue) {
                $this->line("  - {$issue}");
            }

            return 1;
        }

        // Test koneksi dengan environment production sementara (tanpa menyimpan)
        $oldEnv            = $setting->environment;
        $setting->environment = 'production';
        $result            = null;

        try {
            $result = app(MidtransService::class)->testConnection();
        } finally {
            $setting->environment = $oldEnv;
        }

        if (! $result || ! $result['ok']) {
            $this->error('Test koneksi Midtrans production gagal. HTTP ' . ($result['status'] ?? '-'));

            return 1;
        }

        $this->info('Checklist dan test koneksi production: PASSED');

        if ($this->option('apply')) {
            $setting->environment = 'production';
            $setting->save();

            $this->info('Environment Midtrans berhasil di-switch ke production.');

            app(TelegramAlertService::class)->send(
                "Midtrans environment di-switch ke production oleh operator.\nSetting: {$setting->name}",
                'MIDTRANS CUTOVER'
            );
        } else {
            $this->line('Dry-run only. Tambahkan flag --apply untuk switch production.');
        }

        return 0;
    }
)->purpose('Run production checklist and optionally switch Midtrans to production');

// ---------------------------------------------------------------------------
// Hosting: Auto-suspend expired accounts
// ---------------------------------------------------------------------------

Artisan::command(
    'hosting:suspend-expired {--dry-run : Tampilkan daftar tanpa benar-benar suspend}',
    function () {
        $dryRun = $this->option('dry-run');

        $expired = Hosting::query()
            ->where('status', 'active')
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', today())
            ->with(['whmServer'])
            ->get();

        if ($expired->isEmpty()) {
            $this->info('Tidak ada hosting aktif yang kedaluwarsa.');

            return 0;
        }

        $this->info("Ditemukan {$expired->count()} hosting kedaluwarsa." . ($dryRun ? ' [DRY RUN]' : ''));

        $suspended = 0;
        $skipped   = 0;
        $errors    = 0;

        foreach ($expired as $hosting) {
            $label = "{$hosting->domain} (ID: {$hosting->id}, expired: {$hosting->expiry_date->toDateString()})";

            if ($dryRun) {
                $this->line("  [DRY] {$label}");
                continue;
            }

            if (! $hosting->whmServer || $hosting->whmServer->status !== 'active') {
                $this->warn("  SKIP {$label} — WHM server tidak aktif");
                $skipped++;
                continue;
            }

            try {
                ProvisioningJob::enqueue([
                    'hosting_id'    => $hosting->id,
                    'whm_server_id' => $hosting->whm_server_id,
                    'action'        => 'suspend',
                    'request_payload' => ['reason' => 'Auto-suspended: hosting expired on ' . $hosting->expiry_date->toDateString()],
                ]);

                $this->line("  QUEUED {$label}");
                $suspended++;
            } catch (Throwable $e) {
                $this->error("  ERROR {$label}: {$e->getMessage()}");
                $errors++;
            }
        }

        if (! $dryRun) {
            $summary = "Auto-suspend expired hostings selesai. queued={$suspended}, skipped={$skipped}, errors={$errors}";
            $this->info($summary);

            if ($suspended > 0) {
                app(TelegramAlertService::class)->send($summary, 'HOSTING AUTO-SUSPEND');
            }
        }

        return 0;
    }
)->purpose('Auto-suspend all active hostings that have passed their expiry date');

Schedule::command('hosting:suspend-expired')
    ->dailyAt('01:00')
    ->withoutOverlapping();

// ---------------------------------------------------------------------------
// System: Cleanup old logs
// ---------------------------------------------------------------------------

Artisan::command(
    'system:cleanup-logs {--days=90 : Hapus log lebih lama dari N hari}',
    function () {
        $days  = (int) $this->option('days');
        $cutAt = now()->subDays($days);

        $webhooks      = PaymentWebhookLog::query()->where('created_at', '<', $cutAt)->where('processing_status', 'processed')->count();
        $provisionings = ProvisioningJob::query()->where('created_at', '<', $cutAt)->whereIn('status', ['success', 'cancelled'])->count();

        PaymentWebhookLog::query()->where('created_at', '<', $cutAt)->where('processing_status', 'processed')->delete();
        ProvisioningJob::query()->where('created_at', '<', $cutAt)->whereIn('status', ['success', 'cancelled'])->delete();

        $this->info("Cleanup selesai. Webhook logs dihapus: {$webhooks}, Provisioning jobs dihapus: {$provisionings}");

        return 0;
    }
)->purpose('Cleanup old processed webhook and provisioning logs');

Schedule::command('system:cleanup-logs --days=90')
    ->monthly()
    ->withoutOverlapping();
