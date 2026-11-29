<?php

namespace App\Filament\Tenant\Widgets\Retail;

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

    public static function canView(): bool
    {
        if (!tenant_is_retail()) {
            return false;
        }

        $user = Auth::user();
        if (!$user) {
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

        $revenueThisMonth = (float) (clone $salesThisMonthQuery)->sum('grand_total');
        $txCountThisMonth = (clone $salesThisMonthQuery)->count();

        $salesTodayQuery = (clone $salesBase)->whereDate('date', $today);
        $revenueToday = (float) (clone $salesTodayQuery)->sum('grand_total');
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

        $expensesThisMonth = (float) FinanceExpense::query()
            ->forBranch($branchId)
            ->whereYear('date', $now->year)
            ->whereMonth('date', $now->month)
            ->sum('amount');

        $supplierDebt = (float) PurchaseOrder::query()
            ->where('remaining_amount', '>', 0)
            ->where('status', '!=', 'canceled')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->sum('remaining_amount');

        // 3. Produk & Kondisi Stok
        $totalProducts = Product::query()
            ->where(fn ($q) => $q->whereNull('type')->orWhere('type', '!=', 'service'))
            ->count();

        $lowStockCount = Stock::query()
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('stock', '<=', 5)
            ->count();

        // 4. Pelanggan
        $totalClients = Client::count();

        $financeDescription = 'Beban bulan ini: Rp ' . number_format($expensesThisMonth, 0, ',', '.');
        if ($supplierDebt > 0) {
            $financeDescription .= ' • Hutang PO: Rp ' . number_format($supplierDebt, 0, ',', '.');
        }

        return [
            Stat::make('Omset Penjualan Bulan Ini', 'Rp ' . number_format($revenueThisMonth, 0, ',', '.'))
                ->description('Hari ini: Rp ' . number_format($revenueToday, 0, ',', '.'))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Estimasi Laba Kotor', 'Rp ' . number_format($grossProfitThisMonth, 0, ',', '.'))
                ->description($financeDescription)
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color($grossProfitThisMonth >= 0 ? 'primary' : 'danger'),

            Stat::make('Jumlah Produk Aktif', number_format($totalProducts, 0, ',', '.') . ' Produk')
                ->description($lowStockCount > 0 ? "{$lowStockCount} stok varian menipis/habis (≤ 5)" : 'Semua stok aman')
                ->descriptionIcon($lowStockCount > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-cube')
                ->color($lowStockCount > 0 ? 'warning' : 'info'),

            Stat::make('Transaksi POS Bulan Ini', number_format($txCountThisMonth, 0, ',', '.') . ' Struk')
                ->description("Hari ini: {$txCountToday} struk • {$totalClients} pelanggan")
                ->descriptionIcon('heroicon-m-shopping-cart')
                ->color('info'),
        ];
    }
}
