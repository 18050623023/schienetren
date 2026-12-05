<?php

namespace App\Filament\Tenant\Widgets\Retail;

use App\Models\Tenant\Sale;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class RetailSalesChartWidget extends ChartWidget
{
    public ?string $filter = 'year';

    public function getHeading(): ?string
    {
        return __('Sales Revenue Trend (POS)');
    }

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 8,
    ];

    public static function canView(): bool
    {
        if (! tenant_is_retail()) {
            return false;
        }

        $user = Auth::user();
        if (! $user) {
            return false;
        }

        $allowedRoles = array_merge(
            (array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']),
            ['manager', 'finance', 'head_finance']
        );

        return $user->hasRole($allowedRoles);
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
        $branchId = session('current_branch_id');
        $activeFilter = $this->filter;
        $baseQuery = Sale::completed()->forBranch($branchId);

        $data = [];
        $labels = [];

        if ($activeFilter === 'week') {
            for ($i = 6; $i >= 0; $i--) {
                $day = Carbon::now()->subDays($i);
                $labels[] = $day->translatedFormat('d M');
                $data[] = (float) (clone $baseQuery)->whereDate('date', $day->toDateString())->sum('grand_total');
            }
        } elseif ($activeFilter === 'month') {
            for ($i = 29; $i >= 0; $i--) {
                $day = Carbon::now()->subDays($i);
                $labels[] = $day->format('d/m');
                $data[] = (float) (clone $baseQuery)->whereDate('date', $day->toDateString())->sum('grand_total');
            }
        } else {
            for ($i = 11; $i >= 0; $i--) {
                $month = Carbon::now()->startOfMonth()->subMonths($i);
                $labels[] = $month->translatedFormat('M Y');
                $data[] = (float) (clone $baseQuery)
                    ->whereYear('date', $month->year)
                    ->whereMonth('date', $month->month)
                    ->sum('grand_total');
            }
        }

        return [
            'datasets' => [
                [
                    'label' => __('POS Revenue (Rp)'),
                    'data' => $data,
                    'fill' => 'start',
                    'borderColor' => '#10b981',
                    'backgroundColor' => 'rgba(16, 185, 129, 0.12)',
                    'tension' => 0.35,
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
