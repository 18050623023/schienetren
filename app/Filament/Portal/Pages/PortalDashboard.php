<?php

namespace App\Filament\Portal\Pages;

use App\Filament\Portal\Widgets\CustomerOverviewWidget;
use App\Filament\Portal\Widgets\CustomerRecentInvoicesWidget;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

class PortalDashboard extends BaseDashboard
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?string $title = 'Customer Portal';

    public function getTitle(): string|Htmlable
    {
        return __('Welcome, :name', ['name' => Auth::user()->name]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('go_to_billing')
                ->label(__('Buy Plan / Top Up'))
                ->icon('heroicon-o-credit-card')
                ->color('primary')
                ->url(fn () => Billing::getUrl()),
        ];
    }

    public function getWidgets(): array
    {
        return [
            CustomerOverviewWidget::class,
            CustomerRecentInvoicesWidget::class,
        ];
    }
}
