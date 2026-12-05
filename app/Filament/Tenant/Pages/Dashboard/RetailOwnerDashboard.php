<?php

namespace App\Filament\Tenant\Pages\Dashboard;

use App\Filament\Tenant\Widgets\Retail\RetailFinancialOverviewWidget;
use App\Filament\Tenant\Widgets\Retail\RetailPaymentMethodChartWidget;
use App\Filament\Tenant\Widgets\Retail\RetailRecentSalesWidget;
use App\Filament\Tenant\Widgets\Retail\RetailSalesChartWidget;
use App\Filament\Tenant\Widgets\WelcomeTenantWidget;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;
use Illuminate\Support\Facades\Auth;

class RetailOwnerDashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static string $routePath = 'retail-owner';

    protected static ?string $navigationLabel = 'Dashboard';

    public function getTitle(): string
    {
        return __('Store Dashboard');
    }

    public static function canAccess(): bool
    {
        return tenant_is_retail() && Auth::check();
    }

    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'lg' => 12,
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            WelcomeTenantWidget::class,
            AccountWidget::class,
        ];
    }

    public function getWidgets(): array
    {
        return [
            RetailFinancialOverviewWidget::class,
            RetailSalesChartWidget::class,
            RetailPaymentMethodChartWidget::class,
            RetailRecentSalesWidget::class,
        ];
    }
}
