<?php

namespace App\Jobs;

use App\Models\HostingPlan;
use App\Models\ProvisioningJob;
use App\Services\TelegramAlertService;
use App\Services\WhmApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use RuntimeException;
use Throwable;

class ProcessProvisioningJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public int $provisioningJobId) {}

    public function handle(WhmApiService $service): void
    {
        $job = ProvisioningJob::query()->find($this->provisioningJobId);

        if (! $job || ! in_array($job->status, ['queued', 'running'], true)) {
            return;
        }

        $hosting = $job->hosting;
        $server  = $job->whmServer ?: $hosting?->whmServer;

        if (! $hosting || ! $server) {
            $job->update([
                'status'        => 'failed',
                'error_message' => 'Hosting atau WHM server tidak ditemukan.',
                'finished_at'   => Carbon::now(),
            ]);

            return;
        }

        $job->update([
            'status'     => 'running',
            'started_at' => $job->started_at ?: Carbon::now(),
            'attempt'    => $job->attempt + 1,
        ]);

        $result = null;

        try {
            $result = $this->executeAction($job, $service);

            if (! ($result['ok'] ?? false)) {
                $httpStatus = (int) ($result['status'] ?? 0);
                $message    = $this->extractWhmErrorMessage((array) ($result['data'] ?? []));

                throw new RuntimeException("WHM API gagal (HTTP {$httpStatus}): {$message}");
            }

            $job->update([
                'status'           => 'success',
                'response_payload' => $result['data'] ?? null,
                'error_message'    => null,
                'finished_at'      => Carbon::now(),
            ]);

            $this->syncHostingAfterSuccess($job, $result['data'] ?? []);
        } catch (Throwable $e) {
            $responseData = is_array($result) ? ($result['data'] ?? null) : null;

            $job->update([
                'status'           => 'queued',
                'response_payload' => $responseData ?? $job->response_payload,
                'error_message'    => $e->getMessage(),
                'finished_at'      => null,
            ]);

            throw $e;
        }
    }

    public function failed(Throwable $e): void
    {
        $job = ProvisioningJob::query()->find($this->provisioningJobId);

        if (! $job) {
            return;
        }

        $job->update([
            'status'        => 'failed',
            'error_message' => $e->getMessage(),
            'finished_at'   => Carbon::now(),
        ]);

        $this->sendProvisioningFailureAlert($job, $e->getMessage());
    }

    protected function executeAction(ProvisioningJob $job, WhmApiService $service): array
    {
        $hosting = $job->hosting;
        $server  = $job->whmServer ?: $hosting->whmServer;

        return match ($job->action) {
            'create'         => $service->createAccount($hosting, $server),
            'suspend'        => $service->suspendAccount($hosting, $server),
            'unsuspend'      => $service->unsuspendAccount($hosting, $server),
            'terminate'      => $service->terminateAccount($hosting, $server),
            'change_package' => $this->handleChangePackage($job, $service),
            'reset_password' => $service->resetPassword($hosting, $server),
            'sync'           => $service->syncAccount($hosting, $server),
            default          => throw new RuntimeException("Action provisioning tidak valid: {$job->action}"),
        };
    }

    protected function handleChangePackage(ProvisioningJob $job, WhmApiService $service): array
    {
        $hosting       = $job->hosting;
        $server        = $job->whmServer ?: $hosting->whmServer;
        $payloadPlanId = (int) data_get($job->request_payload, 'hosting_plan_id');
        $planId        = $payloadPlanId > 0 ? $payloadPlanId : $hosting->hosting_plan_id;
        $plan          = $planId ? HostingPlan::query()->find($planId) : null;

        if (! $plan) {
            throw new RuntimeException('Hosting plan untuk change package tidak ditemukan.');
        }

        return $service->changePackage($hosting, $server, $plan);
    }

    /**
     * Sync Hosting model setelah aksi WHM berhasil.
     * Parse respons WHM dan simpan data nyata (IP, usage, status) ke DB.
     */
    protected function syncHostingAfterSuccess(ProvisioningJob $job, array $responseData): void
    {
        $hosting = $job->hosting;

        if (! $hosting) {
            return;
        }

        $status = match ($job->action) {
            'create', 'unsuspend', 'change_package', 'reset_password', 'sync' => 'active',
            'suspend'   => 'suspended',
            'terminate' => 'inactive',
            default     => $hosting->status,
        };

        $updates = [
            'status'         => $status,
            'last_synced_at' => Carbon::now(),
        ];

        // ── CREATE: simpan IP yang diberikan WHM ──────────────────────────
        if ($job->action === 'create') {
            $ip = data_get($responseData, 'options.ip')
               ?: data_get($responseData, 'data.options.ip');

            if (filled($ip)) {
                $updates['ip_address'] = $ip;

                // Auto-build cPanel URL dari IP + port WHM standard
                $server = $job->whmServer ?: $hosting->whmServer;
                if ($server) {
                    $scheme = $server->use_ssl ? 'https' : 'http';
                    $updates['access_cpanel'] = "{$scheme}://{$ip}:2083";
                }
            }

            // Simpan package yang di-provision
            $pkg = data_get($responseData, 'options.package')
                ?: data_get($responseData, 'data.options.package');
            if (filled($pkg)) {
                $updates['package'] = $pkg;
            }
        }

        // ── SYNC: tarik data live dari WHM accountsummary ─────────────────
        if ($job->action === 'sync') {
            $acct = data_get($responseData, 'acct.0')
                 ?: data_get($responseData, 'data.acct.0');

            if (is_array($acct) && filled($acct)) {
                $updates = array_merge($updates, $this->mapWhmAccountToHosting($acct, $hosting));
            }
        }

        $hosting->forceFill($updates)->save();
    }

    /**
     * Map field WHM accountsummary ke field Hosting model.
     * Nilai usage disimpan dalam MB (basis sistem).
     */
    protected function mapWhmAccountToHosting(array $acct, $hosting): array
    {
        $mapped = [];

        if (filled($ip = data_get($acct, 'ip'))) {
            $mapped['ip_address'] = $ip;
        }

        if (filled($plan = data_get($acct, 'plan'))) {
            $mapped['package'] = $plan;
        }

        // diskused dalam MB (WHM default unit)
        $diskUsed = data_get($acct, 'diskused');
        if ($diskUsed !== null && $diskUsed !== 'unlimited' && is_numeric($diskUsed)) {
            $mapped['disk_usage'] = (int) $diskUsed;
        }

        // disklimit dalam MB
        $diskLimit = data_get($acct, 'disklimit');
        if ($diskLimit !== null && $diskLimit !== 'unlimited' && is_numeric($diskLimit)) {
            $mapped['quota'] = (int) $diskLimit;
        }

        // bwused dalam MB
        $bwUsed = data_get($acct, 'bwused');
        if ($bwUsed !== null && $bwUsed !== 'unlimited' && is_numeric($bwUsed)) {
            $mapped['bandwidth_usage'] = (int) $bwUsed;
        }

        // Cek status suspended dari WHM
        if (data_get($acct, 'suspended') === '1') {
            $mapped['status'] = 'suspended';
        }

        return $mapped;
    }

    protected function extractWhmErrorMessage(array $payload): string
    {
        $candidates = [
            data_get($payload, 'metadata.reason'),
            data_get($payload, 'metadata.output.raw'),
            data_get($payload, 'data.reason'),
            data_get($payload, 'result.0.statusmsg'),
            data_get($payload, 'error'),
            data_get($payload, 'message'),
        ];

        foreach ($candidates as $candidate) {
            if (filled($candidate)) {
                return (string) $candidate;
            }
        }

        return 'Unknown WHM API error';
    }

    protected function sendProvisioningFailureAlert(ProvisioningJob $job, string $error): void
    {
        $setting = \App\Models\TelegramAlertSetting::query()
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if (! $setting || ! $setting->alert_on_provisioning_failed) {
            return;
        }

        $message = implode("\n", [
            "Job ID: #{$job->id}",
            "Action: {$job->action}",
            "Hosting ID: {$job->hosting_id}",
            "Attempts: {$job->attempt}",
            "Error: {$error}",
        ]);

        app(TelegramAlertService::class)->send($message, 'WHM PROVISIONING FAILED');
    }
}
