<?php

namespace App\Filament\Tenant\Pages;

use BackedEnum;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\Auth;

class OwnerDashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';
    protected static string $routePath = 'owner';
    protected static ?string $title = 'Dashboard Owner';
    protected static ?string $navigationLabel = 'Dashboard';

    // We can also reuse the view if needed, or leave it default to Filament's dashboard view
    protected string $view = 'filament.tenant.pages.dashboard';

    public static function canAccess(): bool
    {
        return Auth::user()->hasRole(settingTenant('tenant_bypass_roles', ['owner']));
    }

    protected function getHeaderWidgets(): array
    {
        return [
            \App\Filament\Tenant\Widgets\WelcomeTenantWidget::class,
            \Filament\Widgets\AccountWidget::class,
            \App\Filament\Tenant\Widgets\DailyOperationsWidget::class,
        ];
    }
}
