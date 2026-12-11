<?php

namespace App\Filament\Tenant\Pages\Dashboard;

use App\Filament\Tenant\Widgets\DailyOperationsWidget;
use App\Filament\Tenant\Widgets\WelcomeTenantWidget;
use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\AccountWidget;
use Illuminate\Support\Facades\Auth;

class TechnicianDashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static string $routePath = 'teknisi';

    protected static ?string $navigationLabel = 'Dashboard';

    public function getTitle(): string
    {
        return __('Technician Dashboard');
    }

    // protected string $view = 'filament.tenant.pages.dashboard.index';

    public static function canAccess(): bool
    {
        if (! tenant_has_service_module()) {
            return false;
        }

        return Auth::user()?->hasRole(settingTenant('tenant_technical_roles', ['teknisi', 'technician'])) ?? false;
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
