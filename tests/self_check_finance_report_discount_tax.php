<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Models\Tenant;
use App\Models\Tenant\Discount;
use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\PaymentMethod;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\SaleItem;
use App\Models\Tenant\Stock;
use App\Models\Tenant\Tax;
use App\Models\Tenant\User;
use App\Services\Pos\PosCheckoutService;
use App\Services\Reports\FinanceReportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;

function checkFinReport(bool $condition, string $message): void
{
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }
    echo "PASS: {$message}" . PHP_EOL;
}

// 1. Verify zero broken <?php( compiled tags across all 4 Blade views
foreach ([
    'resources/views/filament/tenant/pages/reports/finance-report-page.blade.php',
    'resources/views/filament/tenant/pages/reports/hr-report-page.blade.php',
    'resources/views/filament/tenant/pages/reports/inventory-report-page.blade.php',
    'resources/views/filament/tenant/pages/pos-page.blade.php',
] as $relPath) {
    $raw = file_get_contents(__DIR__ . '/../' . $relPath);
    $compiled = Blade::compileString($raw);
    checkFinReport(! str_contains($compiled, '<?php('), "Blade compiles cleanly without unclosed <?php( in {$relPath}");
}

// Find a tenant with at least 1 non-SN product in stock > 0
$targetTenant = null;
foreach (Tenant::all() as $t) {
    $hasStock = $t->run(fn () => Stock::where('stock', '>', 0)
        ->whereHas('productVariant.product', fn ($q) => $q->where('has_sn', false)->where('type', 'product'))
        ->exists());
    if ($hasStock) {
        $targetTenant = $t;
        break;
    }
}

if (! $targetTenant) {
    echo "SKIP: No tenant with non-SN stock > 0 found.\n";
    exit(0);
}

$originalToggles = [];
$createdDiscountIds = [];
$createdTaxIds = [];

try {
    tenancy()->initialize($targetTenant);
    $originalToggles = DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray();

    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::POS->value], ['is_enabled' => true]);
    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::ADVANCED_REPORTS->value], ['is_enabled' => true]);
    Tenant::flushFeatureCache();

    $stock = Stock::where('stock', '>', 0)
        ->whereHas('productVariant.product', fn ($q) => $q->where('has_sn', false)->where('type', 'product'))
        ->firstOrFail();
    $variant = ProductVariant::with('product')->findOrFail($stock->product_variant_id);
    $cashier = User::firstOrFail();
    $pm = PaymentMethod::first();
    Auth::shouldUse('tenant');
    Auth::setUser($cashier);

    $reportService = app(FinanceReportService::class);
    $filters = [
        'branch_id' => $stock->branch_id,
        'date_from' => today()->toDateString(),
        'date_to' => today()->toDateString(),
    ];

    // Capture baseline reports before test POS checkout
    $beforeCashflow = $reportService->getCashFlowReport($filters);
    $beforePL = $reportService->getProfitLossReport($filters);

    $promo = Discount::create([
        'code' => 'FINRPT_' . uniqid(),
        'name' => 'Promo Laporan Keuangan',
        'type' => 'percentage',
        'value' => 20,
        'min_transaction' => 50000,
        'max_discount' => 15000,
        'start_date' => today()->subDay(),
        'end_date' => today()->addDay(),
        'is_active' => true,
    ]);
    $createdDiscountIds[] = $promo->id;

    $tax = Tax::create([
        'code' => 'PPNRPT_' . uniqid(),
        'name' => 'PPN Uji Laporan',
        'rate' => 11,
        'type' => 'percentage',
        'is_active' => true,
    ]);
    $createdTaxIds[] = $tax->id;

    // Checkout: subtotal 100.000, discount 15.000 (net 85.000), tax 9.350, grand_total 94.350, paid_amount 100.000 (change 5.650)
    $checkout = app(PosCheckoutService::class);
    $sale = $checkout->checkout([
        'branch_id' => $stock->branch_id,
        'cashier_id' => $cashier->id,
        'payment_method_id' => $pm?->id,
        'discount_id' => $promo->id,
        'tax_id' => $tax->id,
        'paid_amount' => 100000,
        'items' => [[
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'qty' => 1,
            'unit_price' => 100000,
            'discount_amount' => 0,
        ]],
    ]);

    try {
        $afterCashflow = $reportService->getCashFlowReport($filters);
        $afterPL = $reportService->getProfitLossReport($filters);

        $costPrice = (float) ($variant->purchase_price ?? 0);

        // 2. Cashflow uses grand_total (94.350), NOT paid_amount (100.000)
        $deltaCashIn = round($afterCashflow['summary']['total_cash_in'] - $beforeCashflow['summary']['total_cash_in'], 2);
        checkFinReport($deltaCashIn === 94350.0, "Cashflow adds exact grand_total (94350), excluding change (5650); got {$deltaCashIn}");

        // 3. P&L separates discount & tax cleanly from Net Revenue & Gross Profit
        $deltaGross = round($afterPL['summary']['gross_revenue'] - $beforePL['summary']['gross_revenue'], 2);
        $deltaDiscount = round($afterPL['summary']['total_discount'] - $beforePL['summary']['total_discount'], 2);
        $deltaNetRev = round($afterPL['summary']['total_revenue'] - $beforePL['summary']['total_revenue'], 2);
        $deltaTax = round($afterPL['summary']['total_tax_collected'] - $beforePL['summary']['total_tax_collected'], 2);
        $deltaGrossProfit = round($afterPL['summary']['gross_profit'] - $beforePL['summary']['gross_profit'], 2);

        checkFinReport($deltaGross === 100000.0, "P&L gross_revenue increases by 100000; got {$deltaGross}");
        checkFinReport($deltaDiscount === 15000.0, "P&L total_discount increases by 15000; got {$deltaDiscount}");
        checkFinReport($deltaNetRev === 85000.0, "P&L total_revenue (Net Sales, ex-tax) increases by 85000; got {$deltaNetRev}");
        checkFinReport($deltaTax === 9350.0, "P&L total_tax_collected increases by 9350 (separate non-profit); got {$deltaTax}");
        checkFinReport($deltaGrossProfit === round(85000.0 - $costPrice, 2), 'P&L gross_profit = Net Sales (85000) - COGS (tax excluded)');

        // 4. Breakdowns contain promo & tax entries
        $foundPromo = collect($afterPL['discount_breakdown'])->firstWhere('name', 'Promo Laporan Keuangan');
        $foundTax = collect($afterPL['tax_breakdown'])->firstWhere('name', 'PPN Uji Laporan');
        checkFinReport($foundPromo !== null && (float) $foundPromo['amount'] === 15000.0, 'discount_breakdown records Promo Laporan Keuangan = 15000');
        checkFinReport($foundTax !== null && (float) $foundTax['amount'] === 9350.0, 'tax_breakdown records PPN Uji Laporan = 9350');

        // 5. Print view renders cleanly
        $renderedPrint = view('print.reports.finance-report', [
            'reportData' => $afterPL,
            'filters' => $filters,
            'tab' => 'profit_loss',
            'branch' => null,
            'paymentMethod' => null,
        ])->render();
        checkFinReport(str_contains($renderedPrint, 'Promo Laporan Keuangan') && str_contains($renderedPrint, 'PPN Uji Laporan'), 'Print view renders discount & tax breakdowns cleanly');

        // 6. CSV export streams cleanly
        $csvResponse = $reportService->exportCsv('profit_loss', $filters);
        ob_start();
        $csvResponse->sendContent();
        $csvOutput = ob_get_clean();
        checkFinReport(str_contains($csvOutput, 'Penjualan Kotor') && str_contains($csvOutput, 'PPN Uji Laporan'), 'CSV export includes gross/discount/net/tax rows and breakdowns');
    } finally {
        $checkout->voidSale($sale, 'Self-check cleanup');
        DB::table('stock_movements')->where('source_type', SaleItem::class)
            ->whereIn('source_id', $sale->items()->pluck('id'))
            ->delete();
        $sale->items()->delete();
        $sale->forceDelete();
    }

    echo "ALL FINANCE REPORT DISCOUNT & TAX SELF-CHECKS PASSED!" . PHP_EOL;
} finally {
    if (tenancy()->initialized) {
        if (! empty($createdDiscountIds)) {
            Discount::withTrashed()->whereIn('id', $createdDiscountIds)->forceDelete();
        }
        if (! empty($createdTaxIds)) {
            Tax::withTrashed()->whereIn('id', $createdTaxIds)->forceDelete();
        }
        DB::table('tenant_feature_toggles')->delete();
        if (! empty($originalToggles)) {
            DB::table('tenant_feature_toggles')->insert($originalToggles);
        }
    }
    Tenant::flushFeatureCache();
}
