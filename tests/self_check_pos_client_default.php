<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Filament\Tenant\Pages\PosPage;
use App\Filament\Tenant\Pages\Settings\Actions\LoadTenantSettings;
use App\Filament\Tenant\Pages\Settings\Actions\ResolveAvailableFeatures;
use App\Filament\Tenant\Pages\Settings\Actions\SaveTenantSettings;
use App\Models\Tenant;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Client;
use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\PaymentMethod;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Role;
use App\Models\Tenant\Sale;
use App\Models\Tenant\Setting;
use App\Models\Tenant\Stock;
use App\Models\Tenant\User;
use App\Services\Pos\PosCheckoutService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

function assertPosCheck(bool $condition, string $message): void
{
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }
    echo "PASS: {$message}" . PHP_EOL;
}

$tenant = Tenant::find('schienetren') ?? Tenant::first();
if (! $tenant) {
    echo "SKIP: No tenant available.\n";
    exit(0);
}

$originalSettings = [];
$originalToggles = [];
$createdClientIds = [];
$createdSaleIds = [];
$tempKasirUserId = null;

try {
    tenancy()->initialize($tenant);
    $originalSettings = DB::table('settings')->get()->map(fn ($r) => (array) $r)->toArray();
    $originalToggles = DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray();

    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::POS->value], ['is_enabled' => true]);
    Tenant::flushFeatureCache();

    // 1. Settings load & save for default_client_name
    $customDefaultName = 'Pembeli Walk-in Check ' . uniqid();
    (new SaveTenantSettings())->execute(['default_client_name' => $customDefaultName]);
    settingTenant('default_client_name', null, true);

    $limits = (new ResolveAvailableFeatures())->execute();
    $loaded = (new LoadTenantSettings())->execute($limits);
    assertPosCheck($loaded['default_client_name'] === $customDefaultName, 'LoadTenantSettings returns saved default_client_name');

    // 2. Tenant::getDefaultClient() creates and restores soft-deleted default client cleanly
    $defaultClient = $tenant->getDefaultClient();
    $createdClientIds[] = $defaultClient->id;
    assertPosCheck($defaultClient->name === $customDefaultName, 'Tenant::getDefaultClient() creates client matching default_client_name');

    $defaultClient->delete();
    $restoredClient = $tenant->getDefaultClient();
    assertPosCheck($restoredClient->id === $defaultClient->id && ! $restoredClient->trashed(), 'Tenant::getDefaultClient() restores soft-deleted default client without duplicating');

    // 3. PosPage defaultClientLabel & selectableClients exclude duplicate default client
    $posPage = new PosPage();
    assertPosCheck($posPage->defaultClientLabel === $customDefaultName, 'PosPage::defaultClientLabel reflects settingTenant default_client_name');
    assertPosCheck(
        ! $posPage->selectableClients->pluck('name')->contains($customDefaultName),
        'PosPage::selectableClients excludes default walk-in client to prevent duplicate option'
    );

    // 4. PosCheckoutService auto-links walk-in checkout (client_id = null) to getDefaultClient()
    $stock = Stock::where('stock', '>', 0)
        ->whereHas('productVariant.product', fn ($q) => $q->where('has_sn', false)->where('type', 'product'))
        ->first();
    $cashier = User::first();
    $pm = PaymentMethod::first();
    if ($stock && $cashier) {
        Auth::shouldUse('tenant');
        Auth::setUser($cashier);

        $variant = ProductVariant::with('product')->find($stock->product_variant_id);
        $unitPrice = max(1000, (float) $variant->sale_price);
        $sale = app(PosCheckoutService::class)->checkout([
            'branch_id' => $stock->branch_id,
            'cashier_id' => $cashier->id,
            'client_id' => null,
            'payment_method_id' => $pm?->id,
            'paid_amount' => $unitPrice,
            'items' => [[
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'qty' => 1,
                'unit_price' => $unitPrice,
                'discount_amount' => 0,
            ]],
        ]);
        $createdSaleIds[] = $sale->id;

        assertPosCheck($sale->client_id === $defaultClient->id, 'Walk-in POS checkout automatically assigns defaultClient->id');
        assertPosCheck($sale->client->name === $customDefaultName, 'Walk-in POS sale->client->name matches default_client_name');
        assertPosCheck($defaultClient->sales()->whereKey($sale->id)->exists(), 'Client::sales() relation returns linked POS sale');

        // Reverse stock & delete test sale cleanly
        app(PosCheckoutService::class)->voidSale($sale, 'Self-check cleanup');
        DB::table('stock_movements')->where('source_type', \App\Models\Tenant\SaleItem::class)
            ->whereIn('source_id', $sale->items()->pluck('id'))
            ->delete();
        $sale->items()->delete();
        $sale->forceDelete();
        $createdSaleIds = [];
    } else {
        echo "NOTE: No non-SN stock > 0 on tenant '{$tenant->id}'; checking on dscom...\n";
        $altTenant = Tenant::where('id', '!=', $tenant->id)->first();
        if ($altTenant) {
            $altTenant->run(function () use ($altTenant) {
                $altStock = Stock::where('stock', '>', 0)
                    ->whereHas('productVariant.product', fn ($q) => $q->where('has_sn', false)->where('type', 'product'))
                    ->first();
                $altCashier = User::first();
                if ($altStock && $altCashier) {
                    $altDefault = $altTenant->getDefaultClient();
                    $variant = ProductVariant::with('product')->find($altStock->product_variant_id);
                    $unitPrice = max(1000, (float) $variant->sale_price);
                    $sale = app(PosCheckoutService::class)->checkout([
                        'branch_id' => $altStock->branch_id,
                        'cashier_id' => $altCashier->id,
                        'client_id' => null,
                        'payment_method_id' => PaymentMethod::first()?->id,
                        'paid_amount' => $unitPrice,
                        'items' => [[
                            'product_id' => $variant->product_id,
                            'product_variant_id' => $variant->id,
                            'qty' => 1,
                            'unit_price' => $unitPrice,
                            'discount_amount' => 0,
                        ]],
                    ]);
                    assertPosCheck($sale->client_id === $altDefault->id, "Walk-in POS checkout on '{$altTenant->id}' automatically assigns defaultClient->id");
                    assertPosCheck($altDefault->sales()->whereKey($sale->id)->exists(), "Client::sales() relation returns linked POS sale on '{$altTenant->id}'");

                    app(PosCheckoutService::class)->voidSale($sale, 'Self-check cleanup');
                    DB::table('stock_movements')->where('source_type', \App\Models\Tenant\SaleItem::class)
                        ->whereIn('source_id', $sale->items()->pluck('id'))
                        ->delete();
                    $sale->items()->delete();
                    $sale->forceDelete();
                }
            });
        }
    }

    // 5. Role 'kasir' can access PosPage
    $retailTenant = Tenant::where('store_mode', 'retail')->first();
    if ($retailTenant) {
        $retailTenant->run(function () {
            FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::POS->value], ['is_enabled' => true]);
            Tenant::flushFeatureCache();
            $kasirRole = Role::where('name', 'kasir')->first();
            assertPosCheck($kasirRole !== null, 'Retail tenant has kasir role');

            $tempUser = new User(['name' => 'Kasir Check', 'email' => 'kasir_check_' . uniqid() . '@example.test', 'password' => bcrypt('secret1234'), 'email_verified_at' => now()]);
            // Test without DB insert? Spatie needs saved user; use transaction rollback!
            DB::beginTransaction();
            try {
                $tempUser->saveQuietly();
                $tempUser->assignRole('kasir');
                Auth::shouldUse('tenant');
                Auth::setUser($tempUser);
                assertPosCheck(PosPage::canAccess() === true, 'User with role kasir can access PosPage');
            } finally {
                DB::rollBack();
            }
        });
    }

    echo "ALL TAHAP 1 POS CLIENT & DEFAULT WALK-IN SELF-CHECKS PASSED!" . PHP_EOL;
} finally {
    if (tenancy()->initialized) {
        if (! empty($createdClientIds)) {
            Client::withTrashed()->whereIn('id', $createdClientIds)->forceDelete();
        }
        DB::table('settings')->delete();
        if (! empty($originalSettings)) {
            DB::table('settings')->insert($originalSettings);
        }
        DB::table('tenant_feature_toggles')->delete();
        if (! empty($originalToggles)) {
            DB::table('tenant_feature_toggles')->insert($originalToggles);
        }
        settingTenant('default_client_name', null, true);
    }
    Tenant::flushFeatureCache();
}
