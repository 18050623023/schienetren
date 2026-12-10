<?php

namespace Tests\Feature;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions\ActionStatus;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions\ActionSubmit;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions\VariantLoader;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\AuditStockOpname;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Forms\ProductVariantForm;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support\AuditStockOpnameHelper;
use App\Filament\Tenant\Resources\StockOpnames\Pages\CreateStockOpname;
use App\Filament\Tenant\Resources\StockOpnames\Pages\ListStockOpnames;
use App\Filament\Tenant\Resources\StockOpnames\Pages\ViewInitialStock;
use App\Filament\Tenant\Resources\StockOpnames\RelationManagers\StockOpnameItemsRelationManager;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Filament\Tenant\Resources\Stocks\Pages\ListStocks;
use App\Models\Tenant;
use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\Permission;
use App\Models\Tenant\Product;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\Setting;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockMovement;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\StockOpnameItem;
use App\Models\Tenant\StockOpnameItemSerial;
use App\Models\Tenant\User;
use App\Services\Stock\StockAdjustmentService;
use Exception;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class StockOpnameCriticalFixesTest extends TestCase
{
    public function test_stock_opname_b1_to_b5_critical_fixes(): void
    {
        $this->app->setLocale('en');
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        require_once database_path('migrations/2019_09_15_000010_create_tenants_table.php');
        (new \CreateTenantsTable)->up();
        require_once database_path('migrations/2019_09_15_000020_create_domains_table.php');
        (new \CreateDomainsTable)->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);

        $file = tempnam(database_path(), 'stock-opname-b1-b5-');
        $tenantId = 'so-fixes';

        try {
            DB::table('tenants')->insert([
                'id' => $tenantId,
                'user_id' => 1,
                'data' => json_encode(['tenancy_db_name' => basename($file)]),
            ]);
            DB::table('domains')->insert(['tenant_id' => $tenantId, 'domain' => "{$tenantId}.example.test"]);

            tenancy()->initialize($tenantId);
            Filament::setCurrentPanel(Filament::getPanel('tenant'));

            foreach ([
                '0001_01_01_000000_create_users_table',
                '2025_11_24_003140_create_permission_tables',
                '2025_12_03_015708_create_branches_table',
                '2025_12_10_043540_create_units_table',
                '2025_12_10_080126_create_brands_table',
                '2025_12_10_091521_create_products_table',
                '2025_12_10_125944_create_product_variants_table',
                '2025_12_11_072644_create_stocks_table',
                '2025_12_11_082515_create_product_serials_table',
                '2025_12_11_091602_create_stock_movements_table',
                '2025_12_11_151157_create_stock_opnames_table',
                '2025_12_11_151218_create_stock_opname_items_table',
                '2025_12_11_151230_create_stock_opname_item_serials_table',
                '2026_08_24_142424_create_settings_table',
                '2026_09_03_122153_create_tenant_feature_limits_table',
                '2026_09_03_122159_create_tenant_feature_toggles_table',
            ] as $migration) {
                (require database_path("migrations/tenant/{$migration}.php"))->up();
            }

            DB::table('users')->insert(['name' => 'Auditor', 'email' => 'auditor@example.test', 'password' => 'unused']);
            $user = User::firstOrFail();
            $this->actingAs($user, 'tenant');

            $branchMainId = DB::table('branches')->insertGetId([
                'name' => 'Main Branch', 'code' => 'MAIN', 'phone' => '0811', 'address' => 'HQ', 'is_active' => 1,
            ]);
            $branchSecondId = DB::table('branches')->insertGetId([
                'name' => 'Second Branch', 'code' => 'BR2', 'phone' => '0812', 'address' => 'Cabang 2', 'is_active' => 1,
            ]);

            // Enable STOCK_OPNAME & DATA_IMPORT subscription & toggle
            DB::table('tenant_feature_limits')->insert([
                [
                    'feature_code' => TenantFeature::STOCK_OPNAME->value,
                    'feature_type' => 'boolean',
                    'max_value' => 1,
                    'is_expired' => false,
                    'synced_at' => now(),
                ],
                [
                    'feature_code' => TenantFeature::DATA_IMPORT->value,
                    'feature_type' => 'boolean',
                    'max_value' => 1,
                    'is_expired' => false,
                    'synced_at' => now(),
                ],
            ]);
            FeatureToggle::updateOrCreate(
                ['feature_code' => TenantFeature::STOCK_OPNAME->value],
                ['is_enabled' => true]
            );
            Tenant::flushFeatureCache();

            $snProductId = DB::table('products')->insertGetId([
                'code' => 'P-SN', 'name' => 'Phone', 'type' => 'product', 'has_sn' => 1, 'has_variant' => 0,
            ]);
            $snVariantId = DB::table('product_variants')->insertGetId([
                'product_id' => $snProductId, 'name' => 'Default', 'sku' => 'SKU-SN', 'purchase_price' => 100, 'sale_price' => 200,
            ]);

            $nonSnProductId = DB::table('products')->insertGetId([
                'code' => 'P-NSN', 'name' => 'Cable', 'type' => 'product', 'has_sn' => 0, 'has_variant' => 0,
            ]);
            $nonSnVariantId = DB::table('product_variants')->insertGetId([
                'product_id' => $nonSnProductId, 'name' => 'Default', 'sku' => 'SKU-NSN', 'purchase_price' => 10, 'sale_price' => 20,
            ]);

            Stock::create(['branch_id' => $branchMainId, 'product_id' => $snProductId, 'product_variant_id' => $snVariantId, 'stock' => 2]);
            Stock::create(['branch_id' => $branchMainId, 'product_id' => $nonSnProductId, 'product_variant_id' => $nonSnVariantId, 'stock' => 5]);

            $snOk = ProductSerial::create([
                'branch_id' => $branchMainId, 'product_variant_id' => $snVariantId, 'serial_number' => 'SN-OK', 'status' => 'available',
            ]);
            $snMissing = ProductSerial::create([
                'branch_id' => $branchMainId, 'product_variant_id' => $snVariantId, 'serial_number' => 'SN-MISSING', 'status' => 'available',
            ]);
            $snSold = ProductSerial::create([
                'branch_id' => $branchMainId, 'product_variant_id' => $snVariantId, 'serial_number' => 'SN-SOLD', 'status' => 'sold',
            ]);
            $snLostBefore = ProductSerial::create([
                'branch_id' => $branchMainId, 'product_variant_id' => $snVariantId, 'serial_number' => 'SN-FOUND-BACK', 'status' => 'lost',
            ]);

            // =====================================================================
            // B3: VariantLoader::load maps 'available' -> 'OK' & sets actual_qty
            // =====================================================================
            session()->forget('current_branch_id');
            $loaded = VariantLoader::load(Product::findOrFail($snProductId), $branchMainId);
            $this->assertCount(1, $loaded);
            $this->assertSame(2, $loaded[0]['system_qty']);
            $this->assertSame(2, $loaded[0]['actual_qty']);
            $this->assertSame(0, $loaded[0]['difference']);
            $this->assertCount(2, $loaded[0]['serials']);
            $this->assertSame(['OK', 'OK'], array_column($loaded[0]['serials'], 'status'));

            // =====================================================================
            // B4: ActionSubmit derives actual_qty from serials for has_sn, ignores serials for non-SN
            // =====================================================================
            $audit = StockOpname::create([
                'branch_id' => $branchMainId,
                'reference' => 'SO-B1B4-0001',
                'date' => today(),
                'type' => 'regular',
                'status' => 'in_progress',
                'created_by' => $user->id,
            ]);

            ActionSubmit::submit([
                'items' => [
                    [
                        'product_id' => $snProductId,
                        'product_variant_id' => $snVariantId,
                        'system_qty' => 2,
                        'actual_qty' => 99, // tampered client value must be ignored for has_sn
                        'serials' => [
                            ['product_serial_id' => $snOk->id, 'serial_number' => 'SN-OK', 'status' => 'OK', 'note' => null],
                            ['product_serial_id' => $snMissing->id, 'serial_number' => 'SN-MISSING', 'status' => 'LOST', 'note' => 'Hilang'],
                            ['product_serial_id' => null, 'serial_number' => 'SN-FOUND-BACK', 'status' => 'EXTRA', 'note' => 'Ketemu'],
                        ],
                    ],
                    [
                        'product_id' => $nonSnProductId,
                        'product_variant_id' => $nonSnVariantId,
                        'system_qty' => 5,
                        'actual_qty' => 7,
                        'serials' => [
                            ['serial_number' => 'SHOULD-BE-IGNORED', 'status' => 'EXTRA'],
                        ],
                    ],
                ],
            ], $audit, $branchMainId);

            $snItem = StockOpnameItem::where('stock_opname_id', $audit->id)->where('product_id', $snProductId)->firstOrFail();
            $this->assertSame(2, (int) $snItem->actual_qty);
            $this->assertCount(3, $snItem->serials);

            $nonSnItem = StockOpnameItem::where('stock_opname_id', $audit->id)->where('product_id', $nonSnProductId)->firstOrFail();
            $this->assertSame(7, (int) $nonSnItem->actual_qty);
            $this->assertCount(0, $nonSnItem->serials);

            // B4 form schema check: actual_qty is read-only for serialized products and editable for non-SN
            $snSchema = collect(ProductVariantForm::schema(Product::findOrFail($snProductId)));
            $snActualQty = $snSchema->first(fn ($c) => $c->getName() === 'actual_qty');
            $this->assertTrue($snActualQty->isReadOnly());

            $nonSnSchema = collect(ProductVariantForm::schema(Product::findOrFail($nonSnProductId)));
            $nonSnActualQty = $nonSnSchema->first(fn ($c) => $c->getName() === 'actual_qty');
            $this->assertFalse($nonSnActualQty->isReadOnly());

            // =====================================================================
            // B1: postAuditItem keeps 'sold' untouched, marks missing 'available' as 'lost',
            //     reactivates 'lost' EXTRA as 'available', and rejects EXTRA colliding with 'sold'
            // =====================================================================
            $audit->update(['status' => 'draft']);
            ActionStatus::initialStockPost($audit);

            $this->assertSame('posted', $audit->fresh()->status);
            $this->assertSame('available', $snOk->fresh()->status);
            $this->assertSame('lost', $snMissing->fresh()->status);
            $this->assertSame('available', $snLostBefore->fresh()->status);
            $this->assertSame('sold', $snSold->fresh()->status);

            // B1 negative case: EXTRA colliding with 'sold' must halt & roll back cleanly
            $conflictAudit = StockOpname::create([
                'branch_id' => $branchMainId,
                'reference' => 'SO-B1-CONFLICT',
                'date' => today(),
                'type' => 'regular',
                'status' => 'draft',
                'created_by' => $user->id,
            ]);
            $conflictItem = StockOpnameItem::create([
                'stock_opname_id' => $conflictAudit->id,
                'branch_id' => $branchMainId,
                'product_id' => $snProductId,
                'product_variant_id' => $snVariantId,
                'system_qty' => 2,
                'actual_qty' => 1,
            ]);
            StockOpnameItemSerial::create([
                'stock_opname_item_id' => $conflictItem->id,
                'product_id' => $snProductId,
                'product_variant_id' => $snVariantId,
                'serial_number' => 'SN-SOLD',
                'status' => 'EXTRA',
            ]);

            $halted = false;
            try {
                ActionStatus::initialStockPost($conflictAudit);
            } catch (Halt) {
                $halted = true;
            }
            $this->assertTrue($halted, 'Posting an audit with EXTRA matching a sold serial must halt.');
            $this->assertSame('draft', $conflictAudit->fresh()->status);
            $this->assertSame('sold', $snSold->fresh()->status);
            $this->assertSame('available', $snOk->fresh()->status, 'Rollback must preserve SN-OK as available.');

            // =====================================================================
            // B2: initialStockCancel force-deletes only draft + draft items/serials,
            //     never deleting branch stocks or product_serials
            // =====================================================================
            $existingBranchStock = Stock::create([
                'branch_id' => $branchSecondId, 'product_id' => $nonSnProductId, 'product_variant_id' => $nonSnVariantId, 'stock' => 0,
            ]);
            $existingBranchSerial = ProductSerial::create([
                'branch_id' => $branchSecondId, 'product_variant_id' => $snVariantId, 'serial_number' => 'SN-BR2-KEEP', 'status' => 'available',
            ]);

            $initialDraft = StockOpname::create([
                'branch_id' => $branchSecondId,
                'reference' => 'SO-INIT-0001',
                'date' => today(),
                'type' => 'initial',
                'status' => 'draft',
                'created_by' => $user->id,
            ]);
            $initialItem = StockOpnameItem::create([
                'stock_opname_id' => $initialDraft->id,
                'branch_id' => $branchSecondId,
                'product_id' => $snProductId,
                'product_variant_id' => $snVariantId,
                'system_qty' => 0,
                'actual_qty' => 1,
            ]);
            StockOpnameItemSerial::create([
                'stock_opname_item_id' => $initialItem->id,
                'product_id' => $snProductId,
                'product_variant_id' => $snVariantId,
                'serial_number' => 'SN-DRAFT-ONLY',
                'status' => 'EXTRA',
            ]);

            ActionStatus::initialStockCancel($initialDraft);

            $this->assertNull(StockOpname::withTrashed()->find($initialDraft->id));
            $this->assertSame(0, StockOpnameItem::where('stock_opname_id', $initialDraft->id)->count());
            $this->assertSame(0, StockOpnameItemSerial::where('stock_opname_item_id', $initialItem->id)->count());
            $this->assertNotNull(Stock::find($existingBranchStock->id), 'Branch Stock row must not be deleted.');
            $this->assertNotNull(ProductSerial::find($existingBranchSerial->id), 'Branch ProductSerial row must not be deleted.');

            // B2 table check: no TrashedFilter / RestoreAction in StockOpnamesTable
            $tableSource = file_get_contents(app_path('Filament/Tenant/Resources/StockOpnames/Tables/StockOpnamesTable.php'));
            $this->assertStringNotContainsString('TrashedFilter', $tableSource);
            $this->assertStringNotContainsString('RestoreAction', $tableSource);

            // =====================================================================
            // B5: stockAuditCancel allows canceling 'in_progress', fills cenceled_by/at,
            //     and still aborts 403 when STOCK_OPNAME feature is disabled
            // =====================================================================
            $inProgressAudit = StockOpname::create([
                'branch_id' => $branchMainId,
                'reference' => 'SO-INPROG-0001',
                'date' => today(),
                'type' => 'regular',
                'status' => 'in_progress',
                'created_by' => $user->id,
            ]);

            ActionStatus::stockAuditCancel($inProgressAudit);
            $inProgressAudit->refresh();
            $this->assertSame('canceled', $inProgressAudit->status);
            $this->assertSame($user->id, $inProgressAudit->cenceled_by);
            $this->assertNotNull($inProgressAudit->cenceled_at);

            // Disable STOCK_OPNAME and verify cancel aborts 403
            FeatureToggle::updateOrCreate(
                ['feature_code' => TenantFeature::STOCK_OPNAME->value],
                ['is_enabled' => false]
            );
            Tenant::flushFeatureCache();

            $blockedAudit = StockOpname::create([
                'branch_id' => $branchMainId,
                'reference' => 'SO-BLOCKED-0001',
                'date' => today(),
                'type' => 'initial',
                'status' => 'in_progress',
                'created_by' => $user->id,
            ]);
            // Directly set type to regular to simulate legacy/existing regular opname while feature disabled
            DB::table('stock_opnames')->where('id', $blockedAudit->id)->update(['type' => 'regular']);
            $blockedAudit->refresh();

            $got403 = false;
            try {
                ActionStatus::stockAuditCancel($blockedAudit);
            } catch (HttpException $e) {
                $got403 = $e->getStatusCode() === 403;
            }
            $this->assertTrue($got403, 'stockAuditCancel must abort 403 when STOCK_OPNAME feature is disabled.');

            // B5 StocksTable check: branch-scoped serial check + feature guard around Audit URL
            $stocksTableSource = file_get_contents(app_path('Filament/Tenant/Resources/Stocks/Tables/StocksTable.php'));
            $this->assertStringContainsString('TenantFeature::STOCK_OPNAME', $stocksTableSource);
            $this->assertStringContainsString("where('branch_id', \$record->branch_id)", $stocksTableSource);

            // =====================================================================
            // BATCH 2: B1-Ext, B15, B7, B8, B9, B10, B11
            // =====================================================================
            FeatureToggle::updateOrCreate(
                ['feature_code' => TenantFeature::STOCK_OPNAME->value],
                ['is_enabled' => true]
            );
            Tenant::flushFeatureCache();

            // Cancel leftover in_progress audit from B5 test so Branch 1 starts Batch 2 with only posted/canceled audits
            ActionStatus::stockAuditCancel($blockedAudit);

            // B1-Ext (a): 1 LOST + 1 EXTRA on same product (net difference = 0) creates TWO separate
            // StockMovements (1 OUT with SN LOST, 1 IN with SN EXTRA) and never attaches unchanged OK serials.
            $auditPair = StockOpname::create([
                'branch_id' => $branchMainId,
                'reference' => 'SO-B2-PAIR',
                'date' => today(),
                'type' => 'regular',
                'status' => 'in_progress',
                'created_by' => $user->id,
            ]);

            ActionSubmit::submit([
                'items' => [
                    [
                        'product_id' => $snProductId,
                        'product_variant_id' => $snVariantId,
                        'system_qty' => 2,
                        'actual_qty' => 2,
                        'note' => '1 hilang, 1 ketemu baru',
                        'serials' => [
                            ['product_serial_id' => $snOk->id, 'serial_number' => 'SN-OK', 'status' => 'OK', 'note' => null],
                            ['product_serial_id' => $snLostBefore->id, 'serial_number' => 'SN-FOUND-BACK', 'status' => 'LOST', 'note' => 'Hilang lagi'],
                            ['product_serial_id' => null, 'serial_number' => 'SN-BRAND-NEW', 'status' => 'EXTRA', 'note' => 'Temuan rak belakang'],
                        ],
                    ],
                ],
            ], $auditPair, $branchMainId);

            // B9 + B11: item note saved and VariantLoader::edit returns variant_name & note accurately
            $editedItems = VariantLoader::edit($auditPair, Product::findOrFail($snProductId), $branchMainId);
            $this->assertSame('Default', $editedItems[0]['variant_name']);
            $this->assertSame('1 hilang, 1 ketemu baru', $editedItems[0]['note']);

            $auditPair->update(['status' => 'draft']);
            ActionStatus::initialStockPost($auditPair);

            $pairMovements = StockMovement::where('source_type', StockOpname::class)
                ->where('source_id', $auditPair->id)
                ->with('productSerials')
                ->get();
            $this->assertCount(2, $pairMovements, '1 LOST + 1 EXTRA with net diff 0 must produce 2 separate StockMovements.');

            $outMove = $pairMovements->firstWhere('direction', 'out');
            $inMove = $pairMovements->firstWhere('direction', 'in');
            $this->assertNotNull($outMove);
            $this->assertNotNull($inMove);
            $this->assertSame(1, (int) $outMove->quantity);
            $this->assertSame(['SN-FOUND-BACK'], $outMove->productSerials->pluck('serial_number')->all());
            $this->assertSame(1, (int) $inMove->quantity);
            $this->assertSame(['SN-BRAND-NEW'], $inMove->productSerials->pluck('serial_number')->all());

            // B1-Ext (b): EXTRA matching an 'available' serial in another branch must halt & roll back
            $crossBranchAudit = StockOpname::create([
                'branch_id' => $branchMainId,
                'reference' => 'SO-B2-XBRANCH',
                'date' => today(),
                'type' => 'regular',
                'status' => 'draft',
                'created_by' => $user->id,
            ]);
            $crossItem = StockOpnameItem::create([
                'stock_opname_id' => $crossBranchAudit->id,
                'branch_id' => $branchMainId,
                'product_id' => $snProductId,
                'product_variant_id' => $snVariantId,
                'system_qty' => 2,
                'actual_qty' => 3,
            ]);
            StockOpnameItemSerial::create([
                'stock_opname_item_id' => $crossItem->id,
                'product_id' => $snProductId,
                'product_variant_id' => $snVariantId,
                'serial_number' => 'SN-BR2-KEEP', // available in Branch 2
                'status' => 'EXTRA',
            ]);

            $xBranchHalted = false;
            try {
                ActionStatus::initialStockPost($crossBranchAudit);
            } catch (Halt) {
                $xBranchHalted = true;
            }
            $this->assertTrue($xBranchHalted, 'EXTRA serial available in another branch must be rejected.');
            $this->assertSame('draft', $crossBranchAudit->fresh()->status);
            $this->assertSame('available', $existingBranchSerial->fresh()->status);
            // Clean up pending draft so subsequent B7 audit tests see a clean branch
            ActionStatus::stockAuditCancel($crossBranchAudit);

            // B15: StockAdjustmentService 'lost' status, anti-reactivation of 'sold'/'transfered'/other-branch,
            // and SOP reversing entry (damaged -> available -> lost)
            $adjustService = app(StockAdjustmentService::class);
            $snAdj = ProductSerial::create([
                'branch_id' => $branchMainId, 'product_variant_id' => $snVariantId, 'serial_number' => 'SN-ADJ-1', 'status' => 'available',
            ]);
            $snTransfered = ProductSerial::create([
                'branch_id' => $branchMainId, 'product_variant_id' => $snVariantId, 'serial_number' => 'SN-TRANS-1', 'status' => 'transfered',
            ]);
            Stock::where('branch_id', $branchMainId)->where('product_variant_id', $snVariantId)->update(['stock' => 3]);

            // Out with 'Barang Hilang / Selisih' -> must store 'lost' (not 'missing')
            $adjustService->adjust(
                branchId: $branchMainId,
                productId: $snProductId,
                variantId: $snVariantId,
                direction: 'out',
                quantity: 1,
                reason: 'Barang Hilang / Selisih',
                selectedSerialIds: [$snAdj->id]
            );
            $this->assertSame('lost', $snAdj->fresh()->status);

            // Reversing entry: lost -> available -> damaged -> available -> lost
            $adjustService->adjust(
                branchId: $branchMainId,
                productId: $snProductId,
                variantId: $snVariantId,
                direction: 'in',
                quantity: 1,
                reason: 'Barang Ditemukan Kembali',
                newSerialNumbers: ['SN-ADJ-1']
            );
            $this->assertSame('available', $snAdj->fresh()->status);

            $adjustService->adjust(
                branchId: $branchMainId,
                productId: $snProductId,
                variantId: $snVariantId,
                direction: 'out',
                quantity: 1,
                reason: 'Barang Rusak / Pecah',
                selectedSerialIds: [$snAdj->id]
            );
            $this->assertSame('damaged', $snAdj->fresh()->status);

            $adjustService->adjust(
                branchId: $branchMainId,
                productId: $snProductId,
                variantId: $snVariantId,
                direction: 'in',
                quantity: 1,
                reason: 'Koreksi Fisik Lebih',
                newSerialNumbers: ['SN-ADJ-1']
            );
            $this->assertSame('available', $snAdj->fresh()->status);

            // Reject 'sold' serial on direction = 'in' with ERR_SERIAL_SOLD
            $soldErrCode = null;
            try {
                $adjustService->adjust(
                    branchId: $branchMainId,
                    productId: $snProductId,
                    variantId: $snVariantId,
                    direction: 'in',
                    quantity: 1,
                    reason: 'Retur Pelanggan Manual',
                    newSerialNumbers: ['SN-SOLD']
                );
            } catch (Exception $e) {
                $soldErrCode = $e->getCode();
            }
            $this->assertSame(StockAdjustmentService::ERR_SERIAL_SOLD, $soldErrCode);

            // Reject 'available' serial in another branch with ERR_SERIAL_OTHER_BRANCH
            $otherBranchErrCode = null;
            try {
                $adjustService->adjust(
                    branchId: $branchMainId,
                    productId: $snProductId,
                    variantId: $snVariantId,
                    direction: 'in',
                    quantity: 1,
                    reason: 'Koreksi Fisik Lebih',
                    newSerialNumbers: ['SN-BR2-KEEP']
                );
            } catch (Exception $e) {
                $otherBranchErrCode = $e->getCode();
            }
            $this->assertSame(StockAdjustmentService::ERR_SERIAL_OTHER_BRANCH, $otherBranchErrCode);

            // Reject 'transfered' serial on direction = 'in'
            $transferedBlocked = false;
            try {
                $adjustService->adjust(
                    branchId: $branchMainId,
                    productId: $snProductId,
                    variantId: $snVariantId,
                    direction: 'in',
                    quantity: 1,
                    reason: 'Koreksi Fisik Lebih',
                    newSerialNumbers: [$snTransfered->serial_number]
                );
            } catch (Exception) {
                $transferedBlocked = true;
            }
            $this->assertTrue($transferedBlocked);

            // B10: generateReference uses max sequence withTrashed() so soft-deleted references never collide,
            // and respects custom stock_opname_prefix from SettingsPage.
            $prefix = 'SO-'.now()->format('ym').'-';
            $refOp = StockOpname::create([
                'branch_id' => $branchMainId,
                'reference' => $prefix.'0001',
                'date' => today(),
                'type' => 'initial',
                'status' => 'draft',
                'created_by' => $user->id,
            ]);
            $refOp->delete(); // soft delete
            $this->assertSame($prefix.'0002', AuditStockOpnameHelper::generateReference());

            Setting::updateOrCreate(['key' => 'stock_opname_prefix'], ['value' => 'OPN']);
            settingTenant('stock_opname_prefix', 'SO', true);
            $this->assertSame('OPN-'.now()->format('ym').'-0001', AuditStockOpnameHelper::generateReference());
            Setting::where('key', 'stock_opname_prefix')->delete();
            settingTenant('stock_opname_prefix', 'SO', true);

            // B7 + B11: Same-day re-audit allowed after posted/canceled; posted token cannot be reopened;
            // finishAudit blocked when 0 items counted
            session(['current_branch_id' => $branchMainId]);
            $auditPage = new AuditStockOpname;
            $auditPage->mount();
            $this->assertNull($auditPage->stockOpname, 'Posted/canceled audits today must not block starting a new audit.');

            $postedTokenPage = new AuditStockOpname;
            $postedTokenPage->token = Crypt::encryptString($auditPair->id.'|edit');
            $postedTokenPage->mount();
            $this->assertSame('posted', $auditPair->fresh()->status, 'Edit token must not reopen a posted audit.');

            $emptyAudit = StockOpname::create([
                'branch_id' => $branchMainId,
                'reference' => AuditStockOpnameHelper::generateReference(),
                'date' => today(),
                'type' => 'regular',
                'status' => 'in_progress',
                'created_by' => $user->id,
            ]);
            $emptyPage = new AuditStockOpname;
            $emptyPage->branchId = $branchMainId;
            $emptyPage->stockOpname = $emptyAudit;
            $finishMethod = new ReflectionMethod(AuditStockOpname::class, 'finishAudit');
            $finishMethod->setAccessible(true);
            $finishMethod->invoke($emptyPage);
            $this->assertSame('in_progress', $emptyAudit->fresh()->status, 'Finish Audit must be blocked when 0 products are counted.');

            // B8: item->serials is strictly isolated to its own StockOpnameItem (never pulls serials from other opnames)
            $this->assertSame(
                ['SN-OK', 'SN-FOUND-BACK', 'SN-BRAND-NEW'],
                $auditPair->items()->firstOrFail()->serials()->pluck('serial_number')->all()
            );

            // =====================================================================
            // BATCH 3 (UX1-UX5): Navigation gating, 3-state ListStocks + permissions,
            // 0-item post guard, StockOpnameItemsRelationManager readOnly rules & serial parsing
            // =====================================================================
            // UX2: Sidebar Stock Opname only registers when STOCK_OPNAME feature is enabled
            $this->assertTrue(StockOpnameResource::shouldRegisterNavigation());
            FeatureToggle::updateOrCreate(
                ['feature_code' => TenantFeature::STOCK_OPNAME->value],
                ['is_enabled' => false]
            );
            Tenant::flushFeatureCache();
            $this->assertFalse(StockOpnameResource::shouldRegisterNavigation());

            FeatureToggle::updateOrCreate(
                ['feature_code' => TenantFeature::STOCK_OPNAME->value],
                ['is_enabled' => true]
            );
            Tenant::flushFeatureCache();

            // Guard: posting an empty draft (0 items) must halt and keep status = 'draft'
            $branchFreshId = DB::table('branches')->insertGetId([
                'name' => 'Fresh Branch', 'code' => 'BR3', 'phone' => '0813', 'address' => 'Cabang 3', 'is_active' => 1,
            ]);
            $emptyDraft = StockOpname::create([
                'branch_id' => $branchFreshId,
                'reference' => AuditStockOpnameHelper::generateReference(),
                'date' => today(),
                'type' => 'initial',
                'status' => 'draft',
                'created_by' => $user->id,
            ]);
            $emptyPostHalted = false;
            try {
                ActionStatus::initialStockPost($emptyDraft);
            } catch (Halt) {
                $emptyPostHalted = true;
            }
            $this->assertTrue($emptyPostHalted, 'Posting a draft with 0 items must halt.');
            $this->assertSame('draft', $emptyDraft->fresh()->status);

            // UX3: RelationManager is editable ONLY on draft initial stock when user has update:stock_opname
            $rm = new StockOpnameItemsRelationManager;
            $rm->ownerRecord = $emptyDraft;
            // Without update:stock_opname permission -> read-only
            $this->assertTrue($rm->isReadOnly());

            foreach (['create:stock_opname', 'view:stock_opname', 'viewAny:stock_opname', 'update:stock_opname', 'create:stock'] as $perm) {
                $user->givePermissionTo(Permission::findOrCreate($perm, 'tenant'));
            }
            // With update:stock_opname permission on draft initial -> editable
            $this->assertFalse($rm->isReadOnly());
            // Verify draft item creation + update (including serial sync) works cleanly via RelationManager
            $createDraftItem = new ReflectionMethod(StockOpnameItemsRelationManager::class, 'createDraftItem');
            $createDraftItem->setAccessible(true);
            $createDraftItem->invoke($rm, $emptyDraft, [
                'product_id' => $snProductId,
                'product_variant_id' => $snVariantId,
                'actual_qty' => 2,
                'serial_numbers_text' => "SN-INIT-A\nSN-INIT-B",
                'note' => 'Stok awal cabang 3',
            ]);
            $draftItem = $emptyDraft->items()->firstOrFail();
            $this->assertSame(2, (int) $draftItem->actual_qty);
            $this->assertSame(['SN-INIT-A', 'SN-INIT-B'], $draftItem->serials()->pluck('serial_number')->all());

            $updateDraftItem = new ReflectionMethod(StockOpnameItemsRelationManager::class, 'updateDraftItem');
            $updateDraftItem->setAccessible(true);
            $updateDraftItem->invoke($rm, $emptyDraft, $draftItem, [
                'actual_qty' => 1,
                'serial_numbers_text' => 'SN-INIT-A',
                'note' => 'Koreksi qty',
            ]);
            $this->assertSame(1, (int) $draftItem->fresh()->actual_qty);
            $this->assertSame(['SN-INIT-A'], $draftItem->serials()->pluck('serial_number')->all());

            // Verify ViewInitialStock Review page renders header actions cleanly for draft initial stock
            $viewPage = new ViewInitialStock;
            $viewPage->record = $emptyDraft;
            $viewPage->cacheInteractsWithHeaderActions();
            $viewHeaderNames = collect($viewPage->getCachedHeaderActions())
                ->filter(fn ($a) => $a->isVisible())
                ->flatMap(fn ($a) => $a instanceof ActionGroup ? collect($a->getFlatActions())->filter(fn ($c) => $c->isVisible()) : [$a])
                ->map->getName()
                ->values()
                ->all();
            $this->assertContains('post', $viewHeaderNames);
            $this->assertContains('edit_details', $viewHeaderNames);
            $this->assertContains('importInitialStock', $viewHeaderNames);
            $this->assertContains('importInitialSerials', $viewHeaderNames);
            $this->assertContains('cancel', $viewHeaderNames);

            // Verify StockOpnameItemsRelationManager listens to status updates and immediately switches to read-only on refresh
            $refreshMethod = new ReflectionMethod(StockOpnameItemsRelationManager::class, 'refreshOwnerStatus');
            $onAttributes = $refreshMethod->getAttributes(\Livewire\Attributes\On::class);
            $this->assertCount(1, $onAttributes);
            $this->assertSame('stock-opname-status-updated', $onAttributes[0]->newInstance()->event);
            $this->assertFalse($rm->isReadOnly());
            DB::table('stock_opnames')->where('id', $emptyDraft->id)->update(['status' => 'posted']);
            $rm->refreshOwnerStatus();
            $this->assertTrue($rm->isReadOnly());
            DB::table('stock_opnames')->where('id', $emptyDraft->id)->update(['status' => 'draft']);
            $rm->refreshOwnerStatus();
            $this->assertFalse($rm->isReadOnly());

            // On posted audit (regular) -> always read-only
            $rm->ownerRecord = $auditPair;
            $this->assertTrue($rm->isReadOnly());
            // Serial parser handles newlines & commas cleanly
            $this->assertSame(['SN-1', 'SN-2', 'SN-3'], StockOpnameItemsRelationManager::parseSerialNumbers("SN-1\nSN-2, SN-3\n  "));

            // UX2: ListStocks 3-state contextual header actions
            session(['current_branch_id' => $branchFreshId]);
            // State 2 (active draft exists) -> Review & Post Draft visible, Setup & Adjust hidden
            $stocksPageState2 = new ListStocks;
            $stocksPageState2->cacheInteractsWithHeaderActions();
            $state2Names = collect($stocksPageState2->getCachedHeaderActions())->filter(fn ($a) => $a->isVisible())->map->getName()->values()->all();
            $this->assertSame(['review_initial_draft'], $state2Names);

            // Cancel draft -> returns branch to State 1 (0 stock, no draft) -> Setup + Import visible, Adjust hidden
            ActionStatus::initialStockCancel($emptyDraft);
            $stocksPageState1 = new ListStocks;
            $stocksPageState1->cacheInteractsWithHeaderActions();
            $state1Names = collect($stocksPageState1->getCachedHeaderActions())
                ->filter(fn ($a) => $a->isVisible())
                ->flatMap(fn ($a) => $a instanceof ActionGroup ? collect($a->getFlatActions())->filter(fn ($c) => $c->isVisible()) : [$a])
                ->map->getName()
                ->values()
                ->all();
            $this->assertContains('setup_initial_stock', $state1Names);
            $this->assertContains('importInitialStock', $state1Names);
            $this->assertContains('importInitialSerials', $state1Names);
            $this->assertNotContains('adjust_stock_header', $state1Names);

            // State 3 (branch has posted initial stock) -> Adjust + Initial Stock History visible, Setup & Import hidden
            $postedInitialBr3 = StockOpname::create([
                'branch_id' => $branchFreshId,
                'reference' => AuditStockOpnameHelper::generateReference(),
                'date' => today(),
                'type' => 'initial',
                'status' => 'posted',
                'created_by' => $user->id,
                'posted_by' => $user->id,
                'posted_at' => now(),
            ]);
            $stocksPageState3 = new ListStocks;
            $stocksPageState3->cacheInteractsWithHeaderActions();
            $state3Names = collect($stocksPageState3->getCachedHeaderActions())->filter(fn ($a) => $a->isVisible())->map->getName()->values()->all();
            $this->assertContains('adjust_stock_header', $state3Names);
            $this->assertContains('initial_stock_history', $state3Names);
            $this->assertNotContains('setup_initial_stock', $state3Names);
            $this->assertNotContains('importInitialStock', $state3Names);

            // UX1: CreateStockOpname redirects straight to View (Review Draft)
            $createPage = new CreateStockOpname;
            $createPage->record = $postedInitialBr3;
            $redirectMethod = new ReflectionMethod(CreateStockOpname::class, 'getRedirectUrl');
            $redirectMethod->setAccessible(true);
            $this->assertSame(
                StockOpnameResource::getUrl('view', ['record' => $postedInitialBr3]),
                $redirectMethod->invoke($createPage)
            );

            // UX2: ListStockOpnames dynamic header shows 'continue_active_audit' when branch has in_progress audit
            session(['current_branch_id' => $branchMainId]);
            $opnameListPage = new ListStockOpnames;
            $opnameListPage->cacheInteractsWithHeaderActions();
            $opnameHeaderNames = collect($opnameListPage->getCachedHeaderActions())->filter(fn ($a) => $a->isVisible())->map->getName()->values()->all();
            $this->assertSame(['continue_active_audit'], $opnameHeaderNames);
        } finally {
            Tenant::flushFeatureCache();
            if (tenancy()->initialized) {
                tenancy()->end();
            }
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }
}
