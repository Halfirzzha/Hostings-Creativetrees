<?php

namespace App\Filament\Widgets;

use App\Models\MidtransSetting;
use App\Models\ProvisioningJob;
use App\Models\TelegramAlertSetting;
use App\Models\WhmServer;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SystemHealthWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $whmServer  = WhmServer::query()->where('status', 'active')->latest('id')->first();
        $midtrans   = MidtransSetting::query()->where('is_active', true)->latest('id')->first();
        $telegram   = TelegramAlertSetting::query()->where('is_active', true)->latest('id')->first();

        $queuedJobs  = ProvisioningJob::query()->where('status', 'queued')->count();
        $runningJobs = ProvisioningJob::query()->where('status', 'running')->count();
        $failedJobs  = ProvisioningJob::query()->where('status', 'failed')->whereDate('updated_at', today())->count();

        return [
            Stat::make('WHM Server', $whmServer ? $whmServer->host : 'Tidak dikonfigurasi')
                ->description($whmServer ? "Port {$whmServer->port} · Status: {$whmServer->status}" : 'Tambahkan WHM server aktif')
                ->descriptionIcon($whmServer ? 'heroicon-m-check-circle' : 'heroicon-m-x-circle')
                ->color($whmServer ? 'success' : 'danger')
                ->icon('heroicon-o-cog-6-tooth'),

            Stat::make('Midtrans', $midtrans ? strtoupper($midtrans->environment) : 'Tidak dikonfigurasi')
                ->description($midtrans ? "Setting: {$midtrans->name}" : 'Tambahkan Midtrans setting aktif')
                ->descriptionIcon($midtrans ? ($midtrans->environment === 'production' ? 'heroicon-m-shield-check' : 'heroicon-m-beaker') : 'heroicon-m-x-circle')
                ->color($midtrans ? ($midtrans->environment === 'production' ? 'success' : 'warning') : 'danger')
                ->icon('heroicon-o-credit-card'),

            Stat::make('Telegram Alert', $telegram ? 'Aktif' : 'Tidak dikonfigurasi')
                ->description($telegram ? "Config: {$telegram->name}" : 'Alert notifikasi belum diatur')
                ->descriptionIcon($telegram ? 'heroicon-m-check-circle' : 'heroicon-m-bell-slash')
                ->color($telegram ? 'success' : 'warning')
                ->icon('heroicon-o-chat-bubble-left-right'),

            Stat::make('Antrian Provisioning', (string) ($queuedJobs + $runningJobs))
                ->description("{$queuedJobs} antrian · {$runningJobs} berjalan · {$failedJobs} gagal hari ini")
                ->descriptionIcon($failedJobs > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($failedJobs > 0 ? 'danger' : ($queuedJobs + $runningJobs > 0 ? 'warning' : 'success'))
                ->icon('heroicon-o-arrow-path-rounded-square'),
        ];
    }
}
