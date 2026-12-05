<?php

namespace App\Filament\Portal\Widgets;

use App\Models\Invoice;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class CustomerOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $user = Auth::user();

        // 1. Saldo Wallet
        $balance = $user->wallet ? $user->wallet->balance : 0;

        // 2. Langganan Aktif
        $activeSub = $user->getActiveSubscription();
        $planName = $activeSub ? ($activeSub->plan->name ?? __('Unknown')) : __('No active subscription');

        // 3. Tagihan Belum Dibayar
        $unpaidInvoices = Invoice::where('user_id', $user->id)
            ->whereIn('status', ['unpaid', 'waiting_approval'])
            ->count();

        return [
            Stat::make(__('Wallet Balance'), 'Rp '.number_format($balance, 0, ',', '.'))
                ->description(__('Your current balance'))
                ->descriptionIcon('heroicon-m-wallet')
                ->color('success'),

            Stat::make(__('Active Subscription'), $planName)
                ->description($activeSub ? __('Expires on: :date', ['date' => $activeSub->ends_at->locale(app()->getLocale())->translatedFormat('d M Y')]) : __('Start a subscription now'))
                ->descriptionIcon('heroicon-m-sparkles')
                ->color($activeSub ? 'primary' : 'gray'),

            Stat::make(__('Awaiting Payment'), $unpaidInvoices)
                ->description($unpaidInvoices > 0 ? __('You have invoices to pay') : __('All invoices are paid'))
                ->descriptionIcon('heroicon-m-document-text')
                ->color($unpaidInvoices > 0 ? 'danger' : 'success'),
        ];
    }
}
