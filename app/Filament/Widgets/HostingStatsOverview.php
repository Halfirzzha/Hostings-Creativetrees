<?php

namespace App\Filament\Widgets;

use App\Models\Hosting;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class HostingStatsOverview extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected function getStats(): array
    {
        $active    = Hosting::query()->where('status', 'active')->count();
        $suspended = Hosting::query()->where('status', 'suspended')->count();
        $inactive  = Hosting::query()->where('status', 'inactive')->count();
        $total     = $active + $suspended + $inactive;

        $expiring7  = Hosting::query()
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [today(), today()->addDays(7)])
            ->count();

        $expiring30 = Hosting::query()
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [today()->addDays(8), today()->addDays(30)])
            ->count();

        $expired = Hosting::query()
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', today())
            ->where('status', '!=', 'inactive')
            ->count();

        return [
            Stat::make('Total Hosting', (string) $total)
                ->description("{$active} aktif · {$suspended} suspended · {$inactive} nonaktif")
                ->descriptionIcon('heroicon-m-server-stack')
                ->color('primary')
                ->icon('heroicon-o-server-stack'),

            Stat::make('Hosting Aktif', (string) $active)
                ->description($total > 0 ? round($active / $total * 100) . '% dari total' : 'Belum ada hosting')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success')
                ->icon('heroicon-o-check-circle'),

            Stat::make('Suspended', (string) $suspended)
                ->description($suspended > 0 ? 'Perlu tindakan' : 'Tidak ada yang suspended')
                ->descriptionIcon($suspended > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($suspended > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-pause-circle'),

            Stat::make('Kedaluwarsa < 7 Hari', (string) $expiring7)
                ->description($expiring7 > 0 ? 'Segera hubungi pelanggan' : 'Tidak ada yang mendesak')
                ->descriptionIcon($expiring7 > 0 ? 'heroicon-m-fire' : 'heroicon-m-check-circle')
                ->color($expiring7 > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-calendar-days'),

            Stat::make('Kedaluwarsa 8–30 Hari', (string) $expiring30)
                ->description($expiring30 > 0 ? 'Perlu renewal segera' : 'Aman untuk 30 hari ke depan')
                ->descriptionIcon($expiring30 > 0 ? 'heroicon-m-exclamation-circle' : 'heroicon-m-check-circle')
                ->color($expiring30 > 0 ? 'warning' : 'gray')
                ->icon('heroicon-o-calendar'),

            Stat::make('Sudah Kedaluwarsa', (string) $expired)
                ->description($expired > 0 ? 'Status belum dinonaktifkan' : 'Semua hosting up to date')
                ->descriptionIcon($expired > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-check-circle')
                ->color($expired > 0 ? 'danger' : 'success')
                ->icon('heroicon-o-x-circle'),
        ];
    }
}
