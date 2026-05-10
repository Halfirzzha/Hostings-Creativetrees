<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class RevenueChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Revenue 30 Hari Terakhir';

    protected static ?string $description = 'Total pendapatan harian dari order yang sudah lunas (IDR)';

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $maxHeight = '280px';

    protected function getData(): array
    {
        $paid = Order::query()
            ->where('status', Order::STATUS_PAID)
            ->where('paid_at', '>=', now()->subDays(29)->startOfDay())
            ->selectRaw("DATE(paid_at) as date, SUM(total_amount) as total")
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date')
            ->map(fn ($v) => (float) $v)
            ->all();

        $labels = [];
        $values = [];

        for ($i = 29; $i >= 0; $i--) {
            $date     = now()->subDays($i)->format('Y-m-d');
            $labels[] = now()->subDays($i)->format('d/m');
            $values[] = $paid[$date] ?? 0.0;
        }

        $max = max($values) ?: 1;

        return [
            'datasets' => [
                [
                    'label'           => 'Revenue (IDR)',
                    'data'            => $values,
                    'backgroundColor' => array_map(
                        fn ($v) => $v >= ($max * 0.75)
                            ? 'rgba(245, 158, 11, 0.85)'
                            : 'rgba(245, 158, 11, 0.45)',
                        $values
                    ),
                    'borderColor'     => 'rgba(245, 158, 11, 1)',
                    'borderWidth'     => 1,
                    'borderRadius'    => 4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
                'tooltip' => [
                    'callbacks' => [],
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks'       => [
                        'callback' => 'function(value){return "Rp "+value.toLocaleString("id-ID")}',
                    ],
                ],
            ],
        ];
    }
}
