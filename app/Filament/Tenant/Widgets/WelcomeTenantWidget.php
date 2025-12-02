<?php

namespace App\Filament\Tenant\Widgets;

use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WelcomeTenantWidget extends BaseWidget
{

    protected static ?int $sort = 0;
    protected int|string|array $columnSpan = 1;

    // protected static string $view = 'filament.tenant.widgets.tenant-name-widget';

    protected function getStats(): array
    {
        $tenant = tenancy()->tenant;
        return [
            Stat::make('Tenant', $tenant?->business_name ?? 'Unknown')
                ->description('ID: ' . ($tenant?->id ?? '-')),
        ];
    }
}
