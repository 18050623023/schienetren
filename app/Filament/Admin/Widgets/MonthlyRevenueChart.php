<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Invoice;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class MonthlyRevenueChart extends ChartWidget
{
    public ?string $filter = 'year';

    protected static ?int $sort = 2;

    public function getHeading(): ?string
    {
        return __('Revenue');
    }

    protected function getFilters(): ?array
    {
        return [
            'week' => __('Last 7 Days'),
            'month' => __('Last 30 Days'),
            'year' => __('Last 12 Months'),
        ];
    }

    protected function getData(): array
    {
        $data = [];
        $labels = [];
        $activeFilter = $this->filter;

        if ($activeFilter === 'week') {
            for ($i = 6; $i >= 0; $i--) {
                $day = Carbon::now()->subDays($i);
                $labels[] = $day->translatedFormat('d M');
                $data[] = Invoice::whereDate('created_at', $day)
                    ->where('status', 'paid')
                    ->sum('total_amount');
            }
        } elseif ($activeFilter === 'month') {
            for ($i = 29; $i >= 0; $i--) {
                $day = Carbon::now()->subDays($i);
                $labels[] = $day->translatedFormat('d M');
                $data[] = Invoice::whereDate('created_at', $day)
                    ->where('status', 'paid')
                    ->sum('total_amount');
            }
        } else {
            // default to 'year' (last 12 months)
            for ($i = 11; $i >= 0; $i--) {
                $month = Carbon::now()->subMonths($i);
                $labels[] = $month->translatedFormat('M Y');

                $data[] = Invoice::whereYear('created_at', $month->year)
                    ->whereMonth('created_at', $month->month)
                    ->where('status', 'paid')
                    ->sum('total_amount');
            }
        }

        return [
            'datasets' => [
                [
                    'label' => __('Revenue (Rp)'),
                    'data' => $data,
                    'fill' => 'start',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
