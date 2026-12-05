<?php

namespace App\Filament\Tenant\Widgets\Retail;

use App\Enums\TenantFeature;
use App\Models\Tenant\Client;
use App\Models\Tenant\FinanceExpense;
use App\Models\Tenant\Product;
use App\Models\Tenant\PurchaseOrder;
use App\Models\Tenant\Sale;
use App\Models\Tenant\SaleItem;
use App\Models\Tenant\Stock;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RetailFinancialOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function getSort(): int
    {
        return tenant_is_retail() ? 1 : 10;
    }

    public static function canView(): bool
    {
        $hasPos = tenant()?->hasFeatureCode(TenantFeature::POS) ?? false;
        if (! tenant_is_retail() && ! $hasPos) {
            return false;
        }

        $user = Auth::user();
        if (! $user) {
            return false;
        }

        $allowedRoles = array_merge(
            (array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']),
            ['manager', 'finance', 'head_finance']
        );

        return $user->hasRole($allowedRoles);
    }

    protected function getStats(): array
    {
        $branchId = session('current_branch_id');
        $now = Carbon::now();
        $today = Carbon::today();

        // 1. Omset & Transaksi Penjualan POS
        $salesBase = Sale::completed()->forBranch($branchId);

        $salesThisMonthQuery = (clone $salesBase)
            ->whereYear('date', $now->year)
            ->whereMonth('date', $now->month);

        $revenueThisMonth = (float) (clone $salesThisMonthQuery)->sum(DB::raw('GREATEST(0, subtotal - discount_amount)'));
        $taxCollectedThisMonth = (float) (clone $salesThisMonthQuery)->sum('tax_amount');
        $txCountThisMonth = (clone $salesThisMonthQuery)->count();

        $salesTodayQuery = (clone $salesBase)->whereDate('date', $today);
        $revenueToday = (float) (clone $salesTodayQuery)->sum(DB::raw('GREATEST(0, subtotal - discount_amount)'));
        $txCountToday = (clone $salesTodayQuery)->count();

        // 2. Keuangan: Estimasi Laba Kotor (Omset - HPP), Beban Kas, & Hutang PO
        $cogsThisMonth = (float) SaleItem::query()
            ->whereHas('sale', function ($q) use ($branchId, $now) {
                $q->where('status', 'completed')
                    ->whereYear('date', $now->year)
                    ->whereMonth('date', $now->month)
                    ->when($branchId, fn ($sub) => $sub->where('branch_id', $branchId));
            })
            ->sum(DB::raw('cost_price * qty'));

        $grossProfitThisMonth = $revenueThisMonth - $cogsThisMonth;

        $hasFinanceExpense = tenant()?->hasFeatureCode(TenantFeature::FINANCE_EXPENSE) ?? false;
        $hasPurchaseOrder = tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false;

        $expensesThisMonth = $hasFinanceExpense
            ? (float) FinanceExpense::query()
                ->forBranch($branchId)
                ->whereYear('date', $now->year)
                ->whereMonth('date', $now->month)
                ->sum('amount')
            : 0.0;

        $supplierDebt = $hasPurchaseOrder
            ? (float) PurchaseOrder::query()
                ->where('remaining_amount', '>', 0)
                ->where('status', '!=', 'canceled')
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->sum('remaining_amount')
            : 0.0;

        // 3. Produk & Kondisi Stok
        $totalProducts = Product::query()
            ->where(fn ($q) => $q->whereNull('type')->orWhere('type', '!=', 'service'))
            ->count();

        $lowStockCount = Stock::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('stock', '<=', 5)
            ->count();

        // 4. Pelanggan (tampilkan hanya jika fitur manajemen pelanggan aktif)
        $hasClientFeature = tenant()?->hasFeatureCode(TenantFeature::CLIENT) ?? true;
        $totalClients = $hasClientFeature ? Client::count() : null;

        $financeParts = [];
        if ($hasFinanceExpense) {
            $financeParts[] = __('Expenses this month: Rp :amount', ['amount' => number_format($expensesThisMonth, 0, ',', '.')]);
        }
        if ($hasPurchaseOrder && $supplierDebt > 0) {
            $financeParts[] = __('PO Debt: Rp :amount', ['amount' => number_format($supplierDebt, 0, ',', '.')]);
        }
        if ($taxCollectedThisMonth > 0) {
            $financeParts[] = __('Tax (non-profit): Rp :amount', ['amount' => number_format($taxCollectedThisMonth, 0, ',', '.')]);
        }
        $financeDescription = ! empty($financeParts)
            ? implode(' • ', $financeParts)
            : __('Net revenue minus COGS this month');

        $txDescription = $hasClientFeature
            ? __('Today: :count receipts • :clients customers', ['count' => $txCountToday, 'clients' => $totalClients])
            : __('Today: :count receipts', ['count' => $txCountToday]);

        return [
            Stat::make(__('Monthly Sales Revenue'), 'Rp '.number_format($revenueThisMonth, 0, ',', '.'))
                ->description(__('Today: Rp :amount', ['amount' => number_format($revenueToday, 0, ',', '.')]))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make(__('Estimated Gross Profit'), 'Rp '.number_format($grossProfitThisMonth, 0, ',', '.'))
                ->description($financeDescription)
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color($grossProfitThisMonth >= 0 ? 'primary' : 'danger'),

            Stat::make(__('Active Products'), __(':count Products', ['count' => number_format($totalProducts, 0, ',', '.')]))
                ->description($lowStockCount > 0 ? __(':count variants low/out of stock (≤ 5)', ['count' => $lowStockCount]) : __('All stock levels healthy'))
                ->descriptionIcon($lowStockCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-cube')
                ->color($lowStockCount > 0 ? 'warning' : 'info'),

            Stat::make(__('Monthly POS Transactions'), __(':count Receipts', ['count' => number_format($txCountThisMonth, 0, ',', '.')]))
                ->description($txDescription)
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('info'),
        ];
    }
}
