<?php

namespace App\Filament\Tenant\Pages;

use App\Filament\Tenant\Widgets\WelcomeTenantWidget;
use BackedEnum;
use Filament\Pages\Dashboard as PagesDashboard;
use Filament\Pages\Page;
use Filament\Widgets\AccountWidget;

class Dashboard extends PagesDashboard
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-home';
    protected string $view = 'filament.tenant.pages.dashboard';

    protected function getHeaderWidgets(): array

    {
        return [

            WelcomeTenantWidget::class,
            \App\Filament\Tenant\Widgets\DebtReceivableOverviewWidget::class,
            AccountWidget::class,
            // \App\Filament\Widgets\OrdersStatsWidget::class,
        ];
    }


    public function getColumns(): int | array
    {
        return 2;
    }


    // public function getWidgets(): array
    // {
    //     return [
    //         AccountWidget::class,
    //         WelcomeTenantWidget::class,
    //     ];
    // }

    // protected function getWidgets(): array
    // {
    //     return [
    //         // \App\Filament\Widgets\RevenueChart::class,
    //         // \App\Filament\Widgets\ServicePopularityChart::class,
    //         // \App\Filament\Widgets\CustomerAnalyticsChart::class,
    //     ];
    // }
}
