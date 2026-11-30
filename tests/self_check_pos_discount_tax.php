<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Filament\Tenant\Pages\PosPage;
use App\Filament\Tenant\Pages\Settings\Actions\SaveTenantSettings;
use App\Models\Tenant;
use App\Models\Tenant\Discount;
use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\PaymentMethod;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Sale;
use App\Models\Tenant\SaleItem;
use App\Models\Tenant\Stock;
use App\Models\Tenant\Tax;
use App\Models\Tenant\User;
use App\Services\Pos\PosCheckoutService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

function checkPos2(bool $condition, string $message): void
{
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }
    echo "PASS: {$message}" . PHP_EOL;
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

$originalSettings = [];
$originalToggles = [];
$createdDiscountIds = [];
$createdTaxIds = [];
$createdSaleIds = [];

try {
    tenancy()->initialize($targetTenant);
    $originalSettings = DB::table('settings')->get()->map(fn ($r) => (array) $r)->toArray();
    $originalToggles = DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray();

    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::POS->value], ['is_enabled' => true]);
    Tenant::flushFeatureCache();

    $stock = Stock::where('stock', '>', 0)
        ->whereHas('productVariant.product', fn ($q) => $q->where('has_sn', false)->where('type', 'product'))
        ->firstOrFail();
    $variant = ProductVariant::with('product')->findOrFail($stock->product_variant_id);
    $cashier = User::firstOrFail();
    $pm = PaymentMethod::first();
    Auth::shouldUse('tenant');
    Auth::setUser($cashier);

    $checkout = app(PosCheckoutService::class);
    $cleanupSale = function (Sale $sale) use ($checkout): void {
        $checkout->voidSale($sale, 'Self-check cleanup');
        DB::table('stock_movements')->where('source_type', SaleItem::class)
            ->whereIn('source_id', $sale->items()->pluck('id'))
            ->delete();
        $sale->items()->delete();
        $sale->forceDelete();
    };

    // Create test Discounts & Taxes
    $promoPercent = Discount::create([
        'code' => 'CHK20_' . uniqid(),
        'name' => 'Promo 20% Max 15rb',
        'type' => 'percentage',
        'value' => 20,
        'min_transaction' => 50000,
        'max_discount' => 15000,
        'start_date' => today()->subDay(),
        'end_date' => today()->addWeek(),
        'is_active' => true,
    ]);
    $createdDiscountIds[] = $promoPercent->id;

    $promoExpired = Discount::create([
        'code' => 'EXP_' . uniqid(),
        'name' => 'Promo Expired',
        'type' => 'fixed',
        'value' => 10000,
        'min_transaction' => 0,
        'max_discount' => 10000,
        'start_date' => today()->subMonth(),
        'end_date' => today()->subDay(),
        'is_active' => true,
    ]);
    $createdDiscountIds[] = $promoExpired->id;

    $taxPpn = Tax::create([
        'code' => 'PPN11_' . uniqid(),
        'name' => 'PPN 11%',
        'rate' => 11,
        'type' => 'percentage',
        'is_active' => true,
    ]);
    $createdTaxIds[] = $taxPpn->id;

    $taxFixed = Tax::create([
        'code' => 'SVC5K_' . uniqid(),
        'name' => 'Biaya Layanan',
        'rate' => 5000,
        'type' => 'fixed',
        'is_active' => true,
    ]);
    $createdTaxIds[] = $taxFixed->id;

    // 1. Master Discount percentage with max_discount cap + Master Tax percentage on (subtotal - discount)
    // Subtotal = 100.000 -> 20% = 20.000 -> capped at 15.000 -> taxable = 85.000 -> PPN 11% = 9.350 -> grand_total = 94.350
    $sale1 = $checkout->checkout([
        'branch_id' => $stock->branch_id,
        'cashier_id' => $cashier->id,
        'payment_method_id' => $pm?->id,
        'discount_id' => $promoPercent->id,
        'tax_id' => $taxPpn->id,
        'paid_amount' => 100000,
        'items' => [[
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'qty' => 1,
            'unit_price' => 100000,
            'discount_amount' => 0,
        ]],
    ]);
    $createdSaleIds[] = $sale1->id;

    checkPos2($sale1->discount_id === $promoPercent->id, 'Master discount_id persisted on sale');
    checkPos2((float) $sale1->discount_amount === 15000.0, 'Master percentage discount capped at max_discount (15000)');
    checkPos2($sale1->tax_id === $taxPpn->id, 'Master tax_id persisted on sale');
    checkPos2((float) $sale1->tax_amount === 9350.0, 'Master percentage tax calculated on (subtotal - discount) = 9350');
    checkPos2((float) $sale1->grand_total === 94350.0, 'Grand total = 85000 + 9350 = 94350');
    checkPos2($sale1->discount?->id === $promoPercent->id && $sale1->tax?->id === $taxPpn->id, 'Sale::discount() and Sale::tax() relations resolve');
    $cleanupSale($sale1);
    $createdSaleIds = [];

    // 2. Master Discount rejected when subtotal < min_transaction (30.000 < 50.000)
    $rejectedMin = false;
    try {
        $checkout->checkout([
            'branch_id' => $stock->branch_id,
            'cashier_id' => $cashier->id,
            'payment_method_id' => $pm?->id,
            'discount_id' => $promoPercent->id,
            'paid_amount' => 30000,
            'items' => [[
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'qty' => 1,
                'unit_price' => 30000,
                'discount_amount' => 0,
            ]],
        ]);
    } catch (\Exception $e) {
        $rejectedMin = str_contains($e->getMessage(), 'Minimal transaksi');
    }
    checkPos2($rejectedMin, 'PosCheckoutService rejects master discount when subtotal < min_transaction');

    // 3. Expired master discount rejected
    $rejectedExpired = false;
    try {
        $checkout->checkout([
            'branch_id' => $stock->branch_id,
            'cashier_id' => $cashier->id,
            'payment_method_id' => $pm?->id,
            'discount_id' => $promoExpired->id,
            'paid_amount' => 50000,
            'items' => [[
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'qty' => 1,
                'unit_price' => 50000,
                'discount_amount' => 0,
            ]],
        ]);
    } catch (\Exception $e) {
        $rejectedExpired = str_contains($e->getMessage(), 'tidak aktif');
    }
    checkPos2($rejectedExpired, 'PosCheckoutService rejects expired master discount');

    // 4. Master Fixed Tax + Manual Discount (hybrid mode)
    // Subtotal = 60.000, Manual discount fixed 10.000 -> 50.000, Fixed tax 5.000 -> 55.000
    $sale2 = $checkout->checkout([
        'branch_id' => $stock->branch_id,
        'cashier_id' => $cashier->id,
        'payment_method_id' => $pm?->id,
        'discount_id' => null,
        'discount_type' => 'fixed',
        'discount_value' => 10000,
        'tax_id' => $taxFixed->id,
        'paid_amount' => 55000,
        'items' => [[
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'qty' => 1,
            'unit_price' => 60000,
            'discount_amount' => 0,
        ]],
    ]);
    $createdSaleIds[] = $sale2->id;

    checkPos2($sale2->discount_id === null && (float) $sale2->discount_amount === 10000.0, 'Manual fixed discount works cleanly with discount_id = null');
    checkPos2($sale2->tax_id === $taxFixed->id && (float) $sale2->tax_amount === 5000.0, 'Master fixed tax works cleanly (5000)');
    checkPos2((float) $sale2->grand_total === 55000.0, 'Hybrid manual discount + fixed master tax grand_total = 55000');
    $cleanupSale($sale2);
    $createdSaleIds = [];

    // 5. Full manual discount (%) + manual tax (Rp) backward compatibility
    $sale3 = $checkout->checkout([
        'branch_id' => $stock->branch_id,
        'cashier_id' => $cashier->id,
        'payment_method_id' => $pm?->id,
        'discount_type' => 'percentage',
        'discount_value' => 10,
        'tax_amount' => 2500,
        'paid_amount' => 50000,
        'items' => [[
            'product_id' => $variant->product_id,
            'product_variant_id' => $variant->id,
            'qty' => 1,
            'unit_price' => 50000,
            'discount_amount' => 0,
        ]],
    ]);
    $createdSaleIds[] = $sale3->id;

    checkPos2($sale3->discount_id === null && (float) $sale3->discount_amount === 5000.0, 'Manual percentage discount (10% of 50000 = 5000) works');
    checkPos2($sale3->tax_id === null && (float) $sale3->tax_amount === 2500.0, 'Manual tax (2500) works');
    checkPos2((float) $sale3->grand_total === 47500.0, 'Manual mode grand_total = 47500');
    $cleanupSale($sale3);
    $createdSaleIds = [];

    // 6. Settings pos_default_tax_id auto-selected on PosPage::mount() & live calculation
    (new SaveTenantSettings())->execute(['pos_default_tax_id' => $taxPpn->id]);
    settingTenant('pos_default_tax_id', null, true);

    $page = new PosPage();
    $page->mount();
    checkPos2($page->taxSelection === (string) $taxPpn->id, 'PosPage::mount() auto-selects pos_default_tax_id from Settings');
    $page->cart = [['subtotal' => 100000]];
    $page->discountSelection = (string) $promoPercent->id;
    checkPos2($page->discountAmount === 15000.0, 'PosPage live discountAmount applies master cap (15000)');
    checkPos2($page->computedTaxAmount === 9350.0, 'PosPage live computedTaxAmount applies default master PPN 11% (9350)');
    checkPos2($page->grandTotal === 94350.0, 'PosPage live grandTotal matches server formula (94350)');

    echo "ALL TAHAP 2 POS MASTER DISCOUNT & TAX SELF-CHECKS PASSED!" . PHP_EOL;
} finally {
    if (tenancy()->initialized) {
        if (! empty($createdDiscountIds)) {
            Discount::withTrashed()->whereIn('id', $createdDiscountIds)->forceDelete();
        }
        if (! empty($createdTaxIds)) {
            Tax::withTrashed()->whereIn('id', $createdTaxIds)->forceDelete();
        }
        DB::table('settings')->delete();
        if (! empty($originalSettings)) {
            DB::table('settings')->insert($originalSettings);
        }
        DB::table('tenant_feature_toggles')->delete();
        if (! empty($originalToggles)) {
            DB::table('tenant_feature_toggles')->insert($originalToggles);
        }
        settingTenant('pos_default_tax_id', null, true);
    }
    Tenant::flushFeatureCache();
}
