<?php

namespace Tests\Feature;

use App\Filament\Tenant\Resources\Repairs\RepairWarrantyClaims\Pages\EditRepairWarrantyClaim;
use App\Filament\Tenant\Resources\StockTransfers\Actions\StockTransferActionStatus;
use App\Models\Tenant\Branch;
use App\Models\Tenant\PaymentMethod;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\Repair;
use App\Models\Tenant\RepairDevice;
use App\Models\Tenant\RepairItem;
use App\Models\Tenant\RepairItemWarranty;
use App\Models\Tenant\RepairWarrantyClaim;
use App\Models\Tenant\Role;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockMovement;
use App\Models\Tenant\StockTransfer;
use App\Models\Tenant\StockTransferItem;
use App\Models\Tenant\User;
use Filament\Actions\Action;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BacklogSerialFlowsTest extends TestCase
{
    public function test_stock_transfer_mark_lost_in_transit_handles_partial_received_and_in_transit_transfers(): void
    {
        $this->app->setLocale('en');
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->migrateCentralTables();

        $sqliteFile = tempnam(database_path(), 'backlog-st-');

        try {
            $this->bootTenant('st-lost', $sqliteFile);

            DB::table('users')->insert(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);
            $user = User::firstOrFail();
            $user->assignRole(Role::findOrCreate('owner', 'tenant'));
            $this->actingAs($user);

            $fromBranchId = DB::table('branches')->insertGetId([
                'name' => 'Main Branch', 'code' => 'MAIN', 'phone' => '0811', 'address' => 'HQ', 'is_active' => 1,
            ]);
            $toBranchId = DB::table('branches')->insertGetId([
                'name' => 'Branch 2', 'code' => 'BR2', 'phone' => '0812', 'address' => 'B2', 'is_active' => 1,
            ]);

            $productId = DB::table('products')->insertGetId([
                'code' => 'PRD-SN', 'name' => 'LCD Panel', 'type' => 'product', 'has_sn' => 1,
            ]);
            $variantId = DB::table('product_variants')->insertGetId([
                'product_id' => $productId, 'name' => 'Original', 'sku' => 'LCD-ORI', 'purchase_price' => 500000, 'sale_price' => 750000,
            ]);

            Stock::create([
                'branch_id' => $fromBranchId,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'stock' => 4,
            ]);

            $sn1 = ProductSerial::create(['branch_id' => $fromBranchId, 'product_variant_id' => $variantId, 'serial_number' => 'SN-TRF-1', 'status' => 'available']);
            $sn2 = ProductSerial::create(['branch_id' => $fromBranchId, 'product_variant_id' => $variantId, 'serial_number' => 'SN-TRF-2', 'status' => 'available']);
            $sn3 = ProductSerial::create(['branch_id' => $fromBranchId, 'product_variant_id' => $variantId, 'serial_number' => 'SN-TRF-3', 'status' => 'available']);
            $sn4 = ProductSerial::create(['branch_id' => $fromBranchId, 'product_variant_id' => $variantId, 'serial_number' => 'SN-TRF-4', 'status' => 'available']);

            // 1. Partial received -> close & mark remaining as lost_in_transit
            $transferPartial = StockTransfer::create([
                'code' => 'TRF-202612-0001',
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $toBranchId,
                'date' => now()->toDateString(),
                'status' => 'draft',
                'created_by' => $user->id,
            ]);

            $itemPartial = StockTransferItem::create([
                'stock_transfer_id' => $transferPartial->id,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'qty_sent' => 3,
                'qty_received' => 0,
            ]);

            foreach ([$sn1, $sn2, $sn3] as $sn) {
                $itemPartial->itemSerials()->create(['product_serial_id' => $sn->id]);
            }

            StockTransferActionStatus::shipAction($transferPartial->fresh());
            $this->assertSame('in_transit', $transferPartial->fresh()->status);

            StockTransferActionStatus::receiveAction($transferPartial->fresh(), [[
                'item_id' => $itemPartial->id,
                'qty_received' => 1,
                'received_serials' => [$sn1->id],
            ]]);

            $this->assertSame('partial_received', $transferPartial->fresh()->status);
            $this->assertSame('available', $sn1->fresh()->status);
            $this->assertSame($toBranchId, (int) $sn1->fresh()->branch_id);
            $this->assertSame('transfered', $sn2->fresh()->status);
            $this->assertSame('transfered', $sn3->fresh()->status);

            StockTransferActionStatus::markLostInTransitAction($transferPartial->fresh(), 'Kurir konfirmasi hilang');

            $this->assertSame('received', $transferPartial->fresh()->status);
            $this->assertStringContainsString('[Lost In Transit]', (string) $transferPartial->fresh()->notes);
            $this->assertSame('available', $sn1->fresh()->status);
            $this->assertSame('lost_in_transit', $sn2->fresh()->status);
            $this->assertSame('lost_in_transit', $sn3->fresh()->status);
            $this->assertSame(1, (int) Stock::where('branch_id', $toBranchId)->where('product_variant_id', $variantId)->value('stock'));

            // 2. Full in_transit (0 received) -> close as canceled & mark SN-4 as lost_in_transit
            $transferFullLost = StockTransfer::create([
                'code' => 'TRF-202612-0002',
                'from_branch_id' => $fromBranchId,
                'to_branch_id' => $toBranchId,
                'date' => now()->toDateString(),
                'status' => 'draft',
                'created_by' => $user->id,
            ]);

            $itemFullLost = StockTransferItem::create([
                'stock_transfer_id' => $transferFullLost->id,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'qty_sent' => 1,
                'qty_received' => 0,
            ]);
            $itemFullLost->itemSerials()->create(['product_serial_id' => $sn4->id]);

            StockTransferActionStatus::shipAction($transferFullLost->fresh());
            StockTransferActionStatus::markLostInTransitAction($transferFullLost->fresh(), 'Paket hilang total');

            $this->assertSame('canceled', $transferFullLost->fresh()->status);
            $this->assertSame('lost_in_transit', $sn4->fresh()->status);
            $this->assertSame(1, (int) Stock::where('branch_id', $toBranchId)->where('product_variant_id', $variantId)->value('stock'));
        } finally {
            tenancy()->end();
            @unlink($sqliteFile);
        }
    }

    public function test_repair_warranty_claim_return_and_refund_handles_restock_and_damaged_serials(): void
    {
        $this->app->setLocale('en');
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->migrateCentralTables();

        $sqliteFile = tempnam(database_path(), 'backlog-rwc-');

        try {
            $this->bootTenant('rwc-sn', $sqliteFile);

            DB::table('users')->insert(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);
            $user = User::firstOrFail();
            $user->assignRole(Role::findOrCreate('owner', 'tenant'));
            $this->actingAs($user);

            $branchId = Branch::insertGetId([
                'name' => 'Main Branch', 'code' => 'MAIN', 'phone' => '0811', 'address' => 'HQ', 'is_active' => 1,
            ]);
            session(['current_branch_id' => $branchId]);

            $paymentMethod = PaymentMethod::create(['name' => 'Cash', 'type' => 'cash', 'is_active' => true]);

            $productId = DB::table('products')->insertGetId([
                'code' => 'BAT-01', 'name' => 'Battery', 'type' => 'product', 'has_sn' => 1,
            ]);
            $variantId = DB::table('product_variants')->insertGetId([
                'product_id' => $productId, 'name' => 'Standard', 'sku' => 'BAT-STD', 'purchase_price' => 100000, 'sale_price' => 200000,
            ]);

            Stock::create([
                'branch_id' => $branchId,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'stock' => 0,
            ]);

            $snRestock = ProductSerial::create(['branch_id' => $branchId, 'product_variant_id' => $variantId, 'serial_number' => 'SN-RWC-RESTOCK', 'status' => 'used']);
            $snDamaged = ProductSerial::create(['branch_id' => $branchId, 'product_variant_id' => $variantId, 'serial_number' => 'SN-RWC-DAMAGED', 'status' => 'used']);

            // Claim 1: restock
            $claimRestock = $this->createWarrantyClaimWithSerial($branchId, $user->id, $productId, $variantId, $snRestock, 'REP-001');

            $livewire = app(EditRepairWarrantyClaim::class);
            $livewire->record = $claimRestock;
            $schema = \App\Filament\Tenant\Resources\Repairs\RepairWarrantyClaims\Schemas\RepairWarrantyClaimForm::configure(Schema::make($livewire));
            $processRefundAction = $this->findSchemaAction($schema->getComponents(withHidden: true), 'process_refund');
            $this->assertNotNull($processRefundAction);

            $processRefundAction->record($claimRestock)->data([
                'refund_amount' => 200000,
                'payment_method_id' => $paymentMethod->id,
                'return_item_action' => 'restock',
                'refund_reason' => 'Unit masih bagus dan direstock',
            ])->call();

            $this->assertSame('completed', $claimRestock->fresh()->status);
            $this->assertSame('available', $snRestock->fresh()->status);
            $this->assertSame(1, (int) Stock::where('branch_id', $branchId)->where('product_variant_id', $variantId)->value('stock'));

            $inMovement = StockMovement::where('source_type', RepairWarrantyClaim::class)
                ->where('source_id', $claimRestock->id)
                ->where('direction', 'in')
                ->first();
            $this->assertNotNull($inMovement);
            $this->assertSame([$snRestock->id], $inMovement->productSerials()->pluck('product_serials.id')->all());

            // Claim 2: damaged
            $claimDamaged = $this->createWarrantyClaimWithSerial($branchId, $user->id, $productId, $variantId, $snDamaged, 'REP-002');

            $livewire->record = $claimDamaged;
            $processRefundAction->record($claimDamaged)->data([
                'refund_amount' => 200000,
                'payment_method_id' => $paymentMethod->id,
                'return_item_action' => 'damaged',
                'refund_reason' => 'Part rusak',
            ])->call();

            $this->assertSame('completed', $claimDamaged->fresh()->status);
            $this->assertSame('damaged', $snDamaged->fresh()->status);
            $this->assertSame(1, (int) Stock::where('branch_id', $branchId)->where('product_variant_id', $variantId)->value('stock'));
            $this->assertNull(
                StockMovement::where('source_type', RepairWarrantyClaim::class)
                    ->where('source_id', $claimDamaged->id)
                    ->where('direction', 'in')
                    ->first()
            );
        } finally {
            tenancy()->end();
            @unlink($sqliteFile);
        }
    }

    private function findSchemaAction(array $components, string $name): ?Action
    {
        foreach ($components as $component) {
            if ($component instanceof Action && $component->getName() === $name) {
                return $component;
            }

            if ($component instanceof \Filament\Schemas\Components\Actions) {
                foreach ($component->getChildComponents() as $action) {
                    if ($action instanceof Action && $action->getName() === $name) {
                        return $action;
                    }
                }
            }

            if ($component instanceof Component) {
                foreach ($component->getChildSchemas(withHidden: true) as $childSchema) {
                    $found = $this->findSchemaAction($childSchema->getComponents(withHidden: true), $name);
                    if ($found) {
                        return $found;
                    }
                }
            }
        }

        return null;
    }

    private function createWarrantyClaimWithSerial(
        int $branchId,
        int $userId,
        int $productId,
        int $variantId,
        ProductSerial $serial,
        string $repairCode
    ): RepairWarrantyClaim {
        static $seq = 1;
        $clientId = DB::table('clients')->first()?->id ?? DB::table('clients')->insertGetId([
            'name' => 'Budi',
            'phone' => '08123456789',
            'whatsapp' => '08123456789',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $brandId = DB::table('brands')->first()?->id ?? DB::table('brands')->insertGetId([
            'name' => 'Apple',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $deviceTypeId = DB::table('device_types')->first()?->id ?? DB::table('device_types')->insertGetId([
            'name' => 'Smartphone',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $repair = Repair::create([
            'branch_id' => $branchId,
            'client_id' => $clientId,
            'code' => $repairCode,
            'sequence' => $seq++,
            'status' => 'delivered',
            'created_by' => $userId,
        ]);

        $device = RepairDevice::create([
            'repair_id' => $repair->id,
            'device_type_id' => $deviceTypeId,
            'brand_id' => $brandId,
            'model' => 'iPhone 14',
            'problems' => 'Ganti baterai',
            'status' => 'done',
        ]);

        $repairItem = RepairItem::create([
            'repair_device_id' => $device->id,
            'product_variant_id' => $variantId,
            'qty' => 1,
            'price' => 200000,
        ]);

        $outMovement = StockMovement::create([
            'branch_id' => $branchId,
            'product_id' => $productId,
            'product_variant_id' => $variantId,
            'direction' => 'out',
            'quantity' => 1,
            'note' => 'Pemakaian repair',
            'source_type' => RepairItem::class,
            'source_id' => $repairItem->id,
        ]);
        $outMovement->productSerials()->syncWithoutDetaching([$serial->id]);

        $warranty = RepairItemWarranty::create([
            'repair_item_id' => $repairItem->id,
            'duration_value' => 30,
            'duration_unit' => 'day',
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(25)->toDateString(),
            'status' => 'active',
        ]);

        return RepairWarrantyClaim::create([
            'repair_item_warranty_id' => $warranty->id,
            'claim_date' => now()->toDateString(),
            'problems' => 'Baterai drop',
            'status' => 'pending',
        ]);
    }

    private function migrateCentralTables(): void
    {
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        (require database_path('migrations/0001_01_01_000002_create_jobs_table.php'))->up();
        require_once database_path('migrations/2019_09_15_000010_create_tenants_table.php');
        (new \CreateTenantsTable)->up();
        require_once database_path('migrations/2019_09_15_000020_create_domains_table.php');
        (new \CreateDomainsTable)->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);
    }

    private function bootTenant(string $id, string $sqlitePath): void
    {
        DB::table('tenants')->insert([
            'id' => $id, 'user_id' => 1, 'data' => json_encode(['tenancy_db_name' => basename($sqlitePath)]),
        ]);
        DB::table('domains')->insert(['tenant_id' => $id, 'domain' => "{$id}.example.test"]);
        tenancy()->initialize($id);

        foreach ([
            '0001_01_01_000000_create_users_table',
            '2025_11_24_003140_create_permission_tables',
            '2025_11_24_084815_add_custom_fields_to_roles_table',
            '2025_12_02_153752_create_clients_table',
            '2025_12_03_015708_create_branches_table',
            '2025_12_10_043540_create_units_table',
            '2025_12_10_080126_create_brands_table',
            '2025_12_10_091521_create_products_table',
            '2025_12_10_125944_create_product_variants_table',
            '2025_12_11_072644_create_stocks_table',
            '2025_12_11_082515_create_product_serials_table',
            '2025_12_11_091602_create_stock_movements_table',
            '2026_07_31_130644_create_device_types_table',
            '2026_07_31_133151_create_payment_methods_table',
            '2026_07_31_133508_create_taxes_table',
            '2026_07_31_133510_create_discounts_table',
            '2026_07_31_133911_create_repairs_table',
            '2026_07_31_134000_create_repair_handovers_table',
            '2026_07_31_134849_create_repair_devices_table',
            '2026_07_31_161713_create_repair_photos_table',
            '2026_07_31_162646_create_repair_items_table',
            '2026_07_31_163421_create_repair_item_warranties_table',
            '2026_07_31_225439_create_repair_warranty_claims_table',
            '2026_08_01_001340_create_repair_invoices_table',
            '2026_08_01_140502_create_repair_payments_table',
            '2026_08_14_221331_create_stock_transfers_table',
            '2026_08_24_142424_create_settings_table',
            '2026_08_26_142041_add_position_to_repair_devices_table',
            '2026_09_03_122153_create_tenant_feature_limits_table',
            '2026_09_03_122159_create_tenant_feature_toggles_table',
            '2026_10_08_024137_create_finance_account_categories_table',
            '2026_10_08_024138_create_finance_accounts_table',
            '2026_10_08_024139_create_finance_journals_table',
            '2026_10_08_024140_create_finance_journal_items_table',
            '2026_10_08_024141_create_finance_expenses_table',
            '2026_10_08_024142_create_finance_account_balances_table',
            '2026_10_08_024143_create_finance_cash_shifts_table',
            '2026_10_12_214500_add_refund_support_to_tenant_tables',
        ] as $migration) {
            (require database_path("migrations/tenant/{$migration}.php"))->up();
        }

        DB::table('tenant_feature_limits')->insert([
            [
                'feature_code' => 'stock_transfer',
                'feature_type' => 'boolean',
                'max_value' => '1',
                'is_expired' => false,
                'synced_at' => now(),
            ],
            [
                'feature_code' => \App\Enums\TenantFeature::MAX_MONTHLY_REPAIR->value,
                'feature_type' => 'integer',
                'max_value' => '100',
                'is_expired' => false,
                'synced_at' => now(),
            ],
        ]);
    }
}
