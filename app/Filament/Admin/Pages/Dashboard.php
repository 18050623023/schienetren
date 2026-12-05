<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\UserRoleWidget;
use BackedEnum;
use Filament\Pages\Dashboard as PagesDashboard;
use Filament\Widgets\AccountWidget;

class Dashboard extends PagesDashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';
    // protected string $view = 'filament.admin.pages.dashboard';

    public static function getNavigationLabel(): string
    {
        return __('Dashboard');
    }

    public function getTitle(): string
    {
        return __('Dashboard');
    }

    protected function getHeaderWidgets(): array
    {
        return [
            // AccountWidget::class,
            // UserRoleWidget::class,
            // AccountWidget::class,
            // WelcomeTenantWidget::class,
            // \App\Filament\Widgets\OrdersStatsWidget::class,
        ];
    }
}
