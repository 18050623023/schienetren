<?php

namespace App\Filament\Tenant\Widgets;

use App\Models\Tenant\FinanceExpense;
use App\Models\Tenant\PurchaseOrder;
use App\Models\Tenant\RepairInvoice;
use App\Models\Tenant\RepairPayment;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class DebtReceivableOverviewWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return $user->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']));
    }

    protected function getStats(): array
    {
        $branchId = session('current_branch_id');

        // 1. Data Piutang Pelanggan
        $activeInvoices = RepairInvoice::where('remaining_amount', '>', 0)
            ->where('status', '!=', 'refunded');

        if ($branchId) {
            $activeInvoices->whereHas('repair', fn ($q) => $q->where('branch_id', $branchId));
        }

        $totalReceivable = (float) (clone $activeInvoices)->sum('remaining_amount');
        $unpaidInvoiceCount = (clone $activeInvoices)->count();

        // 2. Piutang Overdue
        $overdueInvoices = (clone $activeInvoices)
            ->whereNotNull('due_date')
            ->where('due_date', '<', now()->toDateString());
        $overdueReceivable = (float) (clone $overdueInvoices)->sum('remaining_amount');
        $overdueCount = (clone $overdueInvoices)->count();

        // 3. Data Hutang Supplier
        $activePOs = PurchaseOrder::where('remaining_amount', '>', 0)
            ->where('status', '!=', 'canceled');

        if ($branchId) {
            $activePOs->where('branch_id', $branchId);
        }

        $totalSupplierDebt = (float) (clone $activePOs)->sum('remaining_amount');
        $unpaidPoCount = (clone $activePOs)->count();

        // 4. Kas Bersih Sederhana (Total Pembayaran Servis - Total Pengeluaran)

        // $totalCashIn = (float) RepairPayment::where(fn ($q) => $q->whereNull('type')->orWhere('type', '!=', 'refund'))->sum('amount');
        // $totalRefund = (float) RepairPayment::where('type', 'refund')->sum('amount');
        // $totalExpense = (float) FinanceExpense::sum('amount');

        $paymentQuery = RepairPayment::query();
        if ($branchId) {
            $paymentQuery->whereHas('repairInvoice.repair', fn ($q) => $q->where('branch_id', $branchId));
        }

        $totalCashIn = (float) (clone $paymentQuery)->where(fn ($q) => $q->whereNull('type')->orWhere('type', '!=', 'refund'))->sum('amount');
        $totalRefund = (float) (clone $paymentQuery)->where('type', 'refund')->sum('amount');

        $expenseQuery = FinanceExpense::query();
        if ($branchId) {
            $expenseQuery->where('branch_id', $branchId);
        }
        $totalExpense = (float) $expenseQuery->sum('amount');
        $netOperatingCash = max(0, ($totalCashIn - $totalRefund) - $totalExpense);

        return [
            Stat::make(__('Total Customer Receivables'), 'Rp '.number_format($totalReceivable, 0, ',', '.'))
                ->description(__(':count unpaid invoices', ['count' => $unpaidInvoiceCount]))
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('danger')
                ->icon('heroicon-o-document-currency-dollar'),

            Stat::make(__('Overdue Receivables'), 'Rp '.number_format($overdueReceivable, 0, ',', '.'))
                ->description(__(':count overdue invoices', ['count' => $overdueCount]))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($overdueCount > 0 ? 'danger' : 'gray')
                ->icon('heroicon-o-clock'),

            Stat::make(__('Total Supplier Debt'), 'Rp '.number_format($totalSupplierDebt, 0, ',', '.'))
                ->description(__(':count unpaid purchase orders', ['count' => $unpaidPoCount]))
                ->descriptionIcon('heroicon-m-truck')
                ->color('warning')
                ->icon('heroicon-o-credit-card'),

            Stat::make(__('Estimated Net Operating Cash'), 'Rp '.number_format($netOperatingCash, 0, ',', '.'))
                ->description(__('Actual service inflows minus cash expenses'))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success')
                ->icon('heroicon-o-wallet'),
        ];
    }
}
