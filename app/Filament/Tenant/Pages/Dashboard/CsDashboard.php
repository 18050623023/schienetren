<?php

namespace App\Filament\Tenant\Pages\Dashboard;

use App\Filament\Tenant\Widgets\DailyOperationsWidget;
use App\Filament\Tenant\Widgets\WelcomeTenantWidget;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Illuminate\Support\Facades\Auth;

class CsDashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static string $routePath = 'cs';

    protected static ?string $navigationLabel = 'Dashboard';

    public function getTitle(): string
    {
        return __('CS Dashboard');
    }
    // protected string $view = 'filament.tenant.pages.dashboard.index';

    public static function canAccess(): bool
    {
        if (! tenant_has_service_module()) {
            return false;
        }

        return Auth::user()?->hasRole(settingTenant('tenant_cs_roles', ['customer_service'])) ?? false;
    }

    protected function getHeaderWidgets(): array
    {
        return [
            WelcomeTenantWidget::class,
            AccountWidget::class,
            DailyOperationsWidget::class,
        ];
    }
}
