<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\PaymentWebhookLog;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BillingStatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $revenueToday   = (float) Order::query()->where('status', Order::STATUS_PAID)->whereDate('paid_at', today())->sum('total_amount');
        $revenueMonth   = (float) Order::query()->where('status', Order::STATUS_PAID)->whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year)->sum('total_amount');
        $pendingCount   = Order::query()->where('status', Order::STATUS_PENDING)->count();
        $pendingValue   = (float) Order::query()->where('status', Order::STATUS_PENDING)->sum('total_amount');
        $paidToday      = Order::query()->where('status', Order::STATUS_PAID)->whereDate('paid_at', today())->count();
        $failedWebhooks = PaymentWebhookLog::query()->where('processing_status', 'failed')->count();
        $newUsers       = User::query()->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();

        return [
            Stat::make('Pendapatan Hari Ini', 'Rp ' . number_format($revenueToday, 0, ',', '.'))
                ->description("{$paidToday} transaksi lunas hari ini")
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color($revenueToday > 0 ? 'success' : 'gray')
                ->icon('heroicon-o-banknotes'),

            Stat::make('Pendapatan Bulan Ini', 'Rp ' . number_format($revenueMonth, 0, ',', '.'))
                ->description(now()->format('F Y'))
                ->descriptionIcon('heroicon-m-calendar')
                ->color('success')
                ->icon('heroicon-o-chart-bar'),

            Stat::make('Order Pending', (string) $pendingCount)
                ->description('Rp ' . number_format($pendingValue, 0, ',', '.') . ' menunggu pembayaran')
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingCount > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-clock'),

            Stat::make('Webhook Gagal', (string) $failedWebhooks)
                ->description($failedWebhooks > 0 ? 'Perlu diretry segera' : 'Semua webhook normal')
                ->descriptionIcon($failedWebhooks > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($failedWebhooks > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-signal'),

            Stat::make('Pelanggan Baru Bulan Ini', (string) $newUsers)
                ->description('Registrasi ' . now()->format('F Y'))
                ->descriptionIcon('heroicon-m-user-plus')
                ->color($newUsers > 0 ? 'info' : 'gray')
                ->icon('heroicon-o-users'),
        ];
    }
}
