<?php

namespace App\Filament\Tenant\Widgets\Retail;

use App\Models\Tenant\PaymentMethod;
use App\Models\Tenant\Sale;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class RetailPaymentMethodChartWidget extends ChartWidget
{
    public ?string $filter = 'month';

    public function getHeading(): ?string
    {
        return __('POS Payment Methods');
    }

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = [
        'default' => 'full',
        'lg' => 4,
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
            'today' => __('Today'),
            'month' => __('This Month'),
            'all' => __('All Time'),
        ];
    }

    protected function getData(): array
    {
        $branchId = session('current_branch_id');
        $query = Sale::completed()->forBranch($branchId);

        if ($this->filter === 'today') {
            $query->whereDate('date', Carbon::today());
        } elseif ($this->filter === 'month') {
            $query->whereYear('date', Carbon::now()->year)
                ->whereMonth('date', Carbon::now()->month);
        }

        $rows = $query
            ->selectRaw('payment_method_id, SUM(grand_total) as total_amount')
            ->groupBy('payment_method_id')
            ->get();

        $methodNames = PaymentMethod::pluck('name', 'id');

        $labels = [];
        $values = [];
        foreach ($rows as $row) {
            $labels[] = $row->payment_method_id
                ? ($methodNames[$row->payment_method_id] ?? __('Method #:id', ['id' => $row->payment_method_id]))
                : __('Cash');
            $values[] = (float) $row->total_amount;
        }

        if (empty($values)) {
            $labels = [__('No transactions yet')];
            $values = [0];
        }

        $palette = ['#10b981', '#3b82f6', '#f59e0b', '#8b5cf6', '#ec4899', '#14b8a6', '#6b7280'];
        $colors = [];
        foreach (array_keys($values) as $idx) {
            $colors[] = $palette[$idx % count($palette)];
        }

        return [
            'datasets' => [
                [
                    'label' => __('Total (Rp)'),
                    'data' => $values,
                    'backgroundColor' => $colors,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
