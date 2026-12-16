<?php

namespace Tests\Feature;

use App\Filament\Tenant\Imports\GoodsReceiptSerialImporter;
use App\Filament\Tenant\Resources\GoodsReceipts\Actions\GoodsReceiptActionStatus;
use App\Filament\Tenant\Resources\GoodsReceipts\Pages\ViewGoodsReceipt;
use App\Models\Tenant;
use App\Models\Tenant\GoodsReceiptItemSerial;
use App\Models\Tenant\GoodsReceipts;
use App\Models\Tenant\GoodsReceiptsItem;
use App\Models\Tenant\Import;
use App\Models\Tenant\Permission;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\PurchaseOrder;
use App\Models\Tenant\PurchaseOrderItem;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockMovement;
use App\Models\Tenant\User;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Facades\Filament;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use League\Csv\Writer as CsvWriter;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class GoodsReceiptSerialTest extends TestCase
{
    private function bootCentralTables(): void
    {
        $this->app->setLocale('en');
        config(['queue.default' => 'database', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        (require database_path('migrations/0001_01_01_000002_create_jobs_table.php'))->up();
        require_once database_path('migrations/2019_09_15_000010_create_tenants_table.php');
        (new \CreateTenantsTable)->up();
        require_once database_path('migrations/2019_09_15_000020_create_domains_table.php');
        (new \CreateDomainsTable)->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);
    }

    /**
     * @param  list<string>  $features
     * @return array{file: string, user: User, mainId: int, otherBranchId: int, supplierId: int, pPhone: int, pCable: int, pSvc: int, vBlk: int, vBlu: int, vCable: int, vSvc: int}
     */
    private function createTenantWorkspace(string $id, array &$files, array $features = ['purchase_order', 'data_import']): array
    {
        $files[] = $file = tempnam(database_path(), 'gr-sn-');
        DB::table('tenants')->insert([
            'id' => $id, 'user_id' => 1, 'data' => json_encode(['tenancy_db_name' => basename($file)]),
        ]);
        DB::table('domains')->insert(['tenant_id' => $id, 'domain' => "{$id}.example.test"]);
        tenancy()->initialize($id);

        foreach ([
            '0001_01_01_000000_create_users_table',
            '2025_11_24_003140_create_permission_tables',
            '2025_12_03_015708_create_branches_table',
            '2025_12_10_043540_create_units_table',
            '2025_12_10_072518_create_suppliers_table',
            '2025_12_10_080126_create_brands_table',
            '2025_12_10_091521_create_products_table',
            '2025_12_10_125944_create_product_variants_table',
            '2025_12_11_072644_create_stocks_table',
            '2025_12_11_082515_create_product_serials_table',
            '2025_12_11_091602_create_stock_movements_table',
            '2026_03_14_122608_create_purchase_orders_table',
            '2026_03_14_122614_create_purchase_order_items_table',
            '2026_04_08_125239_create_goods_receipts_table',
            '2026_04_08_125244_create_goods_receipts_items_table',
            '2026_08_24_142424_create_settings_table',
            '2026_09_03_122153_create_tenant_feature_limits_table',
            '2026_09_03_122159_create_tenant_feature_toggles_table',
            '2026_10_08_024137_create_finance_account_categories_table',
            '2026_10_08_024138_create_finance_accounts_table',
            '2026_10_08_024141_create_finance_expenses_table',
            '2026_10_27_230000_add_attachment_to_purchase_orders_and_goods_receipts',
            '2026_12_05_000001_create_imports_table',
            '2026_12_05_000002_create_failed_import_rows_table',
            '2026_12_05_000003_create_notifications_table',
            '2026_12_15_000001_create_goods_receipt_item_serials_table',
        ] as $migration) {
            (require database_path("migrations/tenant/{$migration}.php"))->up();
        }

        foreach ($features as $featureCode) {
            DB::table('tenant_feature_limits')->insert([
                'feature_code' => $featureCode,
                'feature_type' => 'boolean',
                'max_value' => '1',
                'is_expired' => false,
                'synced_at' => now(),
            ]);
        }

        DB::table('users')->insert(['name' => 'WarehouseAdmin', 'email' => 'wh@example.test', 'password' => 'unused']);
        $user = User::firstOrFail();
        foreach (['create:goods_receipts', 'update:goods_receipts', 'view:goods_receipts', 'viewAny:goods_receipts'] as $perm) {
            $user->givePermissionTo(Permission::findOrCreate($perm, 'tenant'));
        }

        $mainId = DB::table('branches')->insertGetId(['name' => 'Main Branch', 'code' => 'MAIN', 'phone' => '0811', 'address' => 'HQ', 'is_active' => 1]);
        $otherBranchId = DB::table('branches')->insertGetId(['name' => 'Other Branch', 'code' => 'BR2', 'phone' => '0812', 'address' => 'B2', 'is_active' => 1]);
        $supplierId = DB::table('suppliers')->insertGetId(['name' => 'PT Supplier', 'company' => 'PT Supplier Jaya', 'whatsapp' => '0819']);

        $pPhone = DB::table('products')->insertGetId(['code' => 'IPH-15', 'name' => 'iPhone 15', 'type' => 'product', 'has_sn' => 1]);
        $pCable = DB::table('products')->insertGetId(['code' => 'KBL-1', 'name' => 'USB-C Cable', 'type' => 'product', 'has_sn' => 0]);
        $pSvc = DB::table('products')->insertGetId(['code' => 'SVC-1', 'name' => 'Setup Service', 'type' => 'service', 'has_sn' => 0]);

        $vBlk = DB::table('product_variants')->insertGetId(['product_id' => $pPhone, 'name' => 'Black', 'sku' => 'IPH-15-BLK', 'purchase_price' => 1000, 'sale_price' => 1500]);
        $vBlu = DB::table('product_variants')->insertGetId(['product_id' => $pPhone, 'name' => 'Blue', 'sku' => 'IPH-15-BLU', 'purchase_price' => 1000, 'sale_price' => 1500]);
        $vCable = DB::table('product_variants')->insertGetId(['product_id' => $pCable, 'name' => null, 'sku' => 'SKU-NON-SN', 'purchase_price' => 10, 'sale_price' => 20]);
        $vSvc = DB::table('product_variants')->insertGetId(['product_id' => $pSvc, 'name' => null, 'sku' => 'SKU-SVC', 'purchase_price' => 0, 'sale_price' => 50]);

        Filament::setCurrentPanel(Filament::getPanel('tenant'));
        $this->actingAs($user, 'tenant');

        return compact('file', 'user', 'mainId', 'otherBranchId', 'supplierId', 'pPhone', 'pCable', 'pSvc', 'vBlk', 'vBlu', 'vCable', 'vSvc');
    }

    public function test_manual_goods_receipt_serial_sync_validation_and_posting_creates_product_serials_and_pivot(): void
    {
        $this->bootCentralTables();
        $files = [];

        try {
            $ctx = $this->createTenantWorkspace('gr-manual', $files);

            $po = PurchaseOrder::create([
                'code' => 'PO-001',
                'branch_id' => $ctx['mainId'],
                'supplier_id' => $ctx['supplierId'],
                'created_by' => $ctx['user']->id,
                'date' => now()->toDateString(),
                'status' => 'confirmed',
                'total' => 2050,
            ]);

            $poPhoneItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id' => $ctx['pPhone'],
                'product_variant_id' => $ctx['vBlk'],
                'qty' => 2,
                'qty_received' => 0,
                'qty_pending' => 2,
                'price' => 1000,
                'subtotal' => 2000,
            ]);

            $poCableItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'product_id' => $ctx['pCable'],
                'product_variant_id' => $ctx['vCable'],
                'qty' => 5,
                'qty_received' => 0,
                'qty_pending' => 5,
                'price' => 10,
                'subtotal' => 50,
            ]);

            $gr = GoodsReceipts::create([
                'code' => 'GR-001',
                'purchase_order_id' => $po->id,
                'received_by' => $ctx['user']->id,
                'date' => now()->toDateString(),
                'status' => 'draft',
            ]);

            // Draft dengan SN kosong diizinkan disimpan (skenario user lanjut pakai Import SN CSV/XLSX).
            $draftEmptyItems = [
                ['purchase_order_item_id' => $poPhoneItem->id, 'qty_received' => 2, 'serial_numbers_text' => ''],
                ['purchase_order_item_id' => $poCableItem->id, 'qty_received' => 5, 'serial_numbers_text' => ''],
            ];
            GoodsReceiptActionStatus::validateDraftFormItems($draftEmptyItems, $po->id);
            GoodsReceiptActionStatus::syncDraftItems($gr, $draftEmptyItems);

            // Posting harus ditolak dengan Halt bila SN pada draft belum lengkap, dan saldo tetap 0.
            $halted = false;
            try {
                GoodsReceiptActionStatus::confirmAction($gr);
            } catch (Halt) {
                $halted = true;
            }
            $this->assertTrue($halted, 'Expected Halt when posting GR without required serial numbers.');
            $this->assertSame('draft', $gr->fresh()->status);
            $this->assertSame(0, Stock::count());
            $this->assertSame(0, ProductSerial::count());

            // Pre-populate 1 serial note lalu edit draft -> note pada SN yang tetap ada tidak boleh hilang.
            $phoneGrItem = $gr->items()->where('purchase_order_item_id', $poPhoneItem->id)->sole();
            GoodsReceiptItemSerial::create([
                'goods_receipt_item_id' => $phoneGrItem->id,
                'serial_number' => 'SN-MAN-001',
                'note' => 'Keep this note',
            ]);

            $draftWithSerials = [
                ['purchase_order_item_id' => $poPhoneItem->id, 'qty_received' => 2, 'serial_numbers_text' => "SN-MAN-001\nSN-MAN-002"],
                ['purchase_order_item_id' => $poCableItem->id, 'qty_received' => 5, 'serial_numbers_text' => ''],
            ];
            GoodsReceiptActionStatus::validateDraftFormItems($draftWithSerials, $po->id);
            GoodsReceiptActionStatus::syncDraftItems($gr, $draftWithSerials);

            $this->assertSame(
                'Keep this note',
                GoodsReceiptItemSerial::where('serial_number', 'SN-MAN-001')->value('note')
            );

            // Posting GR -> ProductSerial, StockMovement + stock_movement_serials, Stock, dan PO status semuanya konsisten.
            GoodsReceiptActionStatus::confirmAction($gr);

            $gr->refresh();
            $po->refresh();
            $this->assertSame('posted', $gr->status);
            $this->assertSame('completed', $po->status);

            $this->assertSame(2, (int) Stock::where('branch_id', $ctx['mainId'])->where('product_variant_id', $ctx['vBlk'])->value('stock'));
            $this->assertSame(5, (int) Stock::where('branch_id', $ctx['mainId'])->where('product_variant_id', $ctx['vCable'])->value('stock'));

            $serials = ProductSerial::where('branch_id', $ctx['mainId'])
                ->where('product_variant_id', $ctx['vBlk'])
                ->orderBy('serial_number')
                ->get();
            $this->assertSame(['SN-MAN-001', 'SN-MAN-002'], $serials->pluck('serial_number')->all());
            $this->assertSame(['available', 'available'], $serials->pluck('status')->all());

            // Pivot goods_receipt_item_serials.product_serial_id harus terisi.
            $this->assertSame(
                $serials->pluck('id')->all(),
                $phoneGrItem->serials()->orderBy('serial_number')->pluck('product_serial_id')->all()
            );

            // StockMovement untuk item SN wajib punya pivot stock_movement_serials; item non-SN kosong.
            $snMovement = StockMovement::where('source_type', 'purchase')
                ->where('source_id', $gr->id)
                ->where('product_variant_id', $ctx['vBlk'])
                ->sole();
            $this->assertSame(2, (int) $snMovement->quantity);
            $this->assertSame(2, $snMovement->productSerials()->count());

            $nonSnMovement = StockMovement::where('source_type', 'purchase')
                ->where('source_id', $gr->id)
                ->where('product_variant_id', $ctx['vCable'])
                ->sole();
            $this->assertSame(5, (int) $nonSnMovement->quantity);
            $this->assertSame(0, $nonSnMovement->productSerials()->count());

            // Double-post GR yang sudah posted wajib ditolak 403.
            $this->expectException(HttpException::class);
            GoodsReceiptActionStatus::confirmAction($gr);
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    public function test_goods_receipt_posting_blocks_duplicate_existing_and_canceled_serials(): void
    {
        $this->bootCentralTables();
        $files = [];

        try {
            $ctx = $this->createTenantWorkspace('gr-guards', $files);

            // SN eksisting dengan berbagai status — semuanya harus ditolak untuk penerimaan PO baru.
            ProductSerial::create(['branch_id' => $ctx['otherBranchId'], 'product_variant_id' => $ctx['vBlk'], 'serial_number' => 'SN-AVAIL-BR2', 'status' => 'available']);
            ProductSerial::create(['branch_id' => $ctx['mainId'], 'product_variant_id' => $ctx['vBlk'], 'serial_number' => 'SN-SOLD', 'status' => 'sold']);
            ProductSerial::create(['branch_id' => $ctx['mainId'], 'product_variant_id' => $ctx['vBlu'], 'serial_number' => 'SN-OTHER-VAR', 'status' => 'damaged']);

            $po = PurchaseOrder::create([
                'code' => 'PO-GUARD',
                'branch_id' => $ctx['mainId'],
                'supplier_id' => $ctx['supplierId'],
                'created_by' => $ctx['user']->id,
                'date' => now()->toDateString(),
                'status' => 'confirmed',
                'total' => 2000,
            ]);
            $poItem1 = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id, 'product_id' => $ctx['pPhone'], 'product_variant_id' => $ctx['vBlk'],
                'qty' => 2, 'qty_received' => 0, 'qty_pending' => 2, 'price' => 1000, 'subtotal' => 2000,
            ]);
            $poItem2 = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id, 'product_id' => $ctx['pPhone'], 'product_variant_id' => $ctx['vBlu'],
                'qty' => 1, 'qty_received' => 0, 'qty_pending' => 1, 'price' => 1000, 'subtotal' => 1000,
            ]);

            foreach (['SN-AVAIL-BR2', 'SN-SOLD', 'SN-OTHER-VAR'] as $conflictingSn) {
                try {
                    GoodsReceiptActionStatus::assertSerialAvailableForPurchase($conflictingSn, $ctx['vBlk']);
                    $this->fail("Expected conflict exception for {$conflictingSn}");
                } catch (RuntimeException $e) {
                    $this->assertStringContainsString($conflictingSn, $e->getMessage());
                }
            }

            // Duplikat SN lintas item dalam 1 GR harus ditolak saat posting (dan rollback penuh).
            $gr = GoodsReceipts::create([
                'code' => 'GR-DUP', 'purchase_order_id' => $po->id, 'received_by' => $ctx['user']->id,
                'date' => now()->toDateString(), 'status' => 'draft',
            ]);
            $item1 = GoodsReceiptsItem::create(['goods_receipt_id' => $gr->id, 'purchase_order_item_id' => $poItem1->id, 'qty_received' => 1]);
            $item2 = GoodsReceiptsItem::create(['goods_receipt_id' => $gr->id, 'purchase_order_item_id' => $poItem2->id, 'qty_received' => 1]);
            GoodsReceiptItemSerial::create(['goods_receipt_item_id' => $item1->id, 'serial_number' => 'SN-CROSS-DUP']);
            GoodsReceiptItemSerial::create(['goods_receipt_item_id' => $item2->id, 'serial_number' => 'SN-CROSS-DUP']);

            $halted = false;
            try {
                GoodsReceiptActionStatus::confirmAction($gr);
            } catch (Halt) {
                $halted = true;
            }
            $this->assertTrue($halted);
            $this->assertSame('draft', $gr->fresh()->status);
            $this->assertSame(0, Stock::count());
            $this->assertNull(ProductSerial::where('serial_number', 'SN-CROSS-DUP')->first());

            // GR yang sudah canceled tidak boleh diposting.
            GoodsReceiptActionStatus::cancelAction($gr);
            $this->assertSame('canceled', $gr->fresh()->status);

            $this->expectException(HttpException::class);
            GoodsReceiptActionStatus::confirmAction($gr->fresh());
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    public function test_bulk_csv_and_xlsx_serial_import_syncs_qty_validates_quota_and_posts_cleanly(): void
    {
        $this->bootCentralTables();
        $header = ['sku', 'serial_number', 'note'];
        $rows = [
            ['IPH-15-BLK', 'SN-IMP-001', 'Box A'],
            ['IPH-15-BLK', 'SN-IMP-002', 'Box A'],
            ['IPH-15-BLK', 'SN-IMP-003', 'Exceeds PO qty (2)'],
            ['IPH-15-BLK', 'SN-IMP-001', 'Duplicate in file/draft'],
            ['IPH-15-BLK', 'SN-EXIST-AVAIL', 'Already available in branch'],
            ['IPH-15-BLK', 'SN-EXIST-SOLD', 'Already sold'],
            ['IPH-15-BLK', 'SN-EXIST-OTHER-VAR', 'Registered to other variant'],
            ['IPH-15-BLU', 'SN-NOT-IN-PO', 'SKU not on PO'],
            ['SKU-NON-SN', 'SN-NON-SN', 'Non-SN product'],
            ['SKU-SVC', 'SN-SVC', 'Service product'],
        ];

        $files = [];
        Storage::fake('import-test');

        try {
            foreach (['gr-csv', 'gr-xlsx'] as $id) {
                $ctx = $this->createTenantWorkspace($id, $files);

                ProductSerial::create(['branch_id' => $ctx['otherBranchId'], 'product_variant_id' => $ctx['vBlk'], 'serial_number' => 'SN-EXIST-AVAIL', 'status' => 'available']);
                ProductSerial::create(['branch_id' => $ctx['mainId'], 'product_variant_id' => $ctx['vBlk'], 'serial_number' => 'SN-EXIST-SOLD', 'status' => 'sold']);
                ProductSerial::create(['branch_id' => $ctx['mainId'], 'product_variant_id' => $ctx['vBlu'], 'serial_number' => 'SN-EXIST-OTHER-VAR', 'status' => 'available']);

                $po = PurchaseOrder::create([
                    'code' => 'PO-IMP', 'branch_id' => $ctx['mainId'], 'supplier_id' => $ctx['supplierId'],
                    'created_by' => $ctx['user']->id, 'date' => now()->toDateString(), 'status' => 'confirmed', 'total' => 2000,
                ]);
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id, 'product_id' => $ctx['pPhone'], 'product_variant_id' => $ctx['vBlk'],
                    'qty' => 2, 'qty_received' => 0, 'qty_pending' => 2, 'price' => 1000, 'subtotal' => 2000,
                ]);

                $gr = GoodsReceipts::create([
                    'code' => 'GR-IMP', 'purchase_order_id' => $po->id, 'received_by' => $ctx['user']->id,
                    'date' => now()->toDateString(), 'status' => 'draft',
                ]);

                // Ambil aksi Import Serial Numbers (SN) langsung dari ViewGoodsReceipt header actions.
                $viewPage = new ViewGoodsReceipt;
                $viewPage->record = $gr;
                $viewPage->cacheInteractsWithHeaderActions();
                $importAction = collect($viewPage->getCachedHeaderActions())
                    ->first(fn ($a) => $a->getName() === 'importGoodsReceiptSerials');
                $this->assertNotNull($importAction);
                $this->assertTrue($importAction->isAuthorized());

                if ($id === 'gr-xlsx') {
                    $exampleXlsx = TestResponse::fromBaseResponse($importAction->getModalAction('downloadExampleXlsx')->call())->streamedContent();
                    $this->assertSame($header, $this->readXlsxBytes($exampleXlsx)[0]);
                    $upload = $this->fakeTempUpload('gr-serials.xlsx', $this->buildXlsxBytes([$header, ...$rows]));
                } else {
                    $csv = CsvWriter::fromString()->setDelimiter(';');
                    $csv->insertOne($header);
                    foreach ($rows as $row) {
                        $csv->insertOne($row);
                    }
                    $upload = $this->fakeTempUpload('gr-serials.csv', $csv->toString());
                }

                try {
                    $importAction->data(['file' => $upload, 'columnMap' => array_combine($header, $header)])->call();
                } finally {
                    $upload->delete();
                }

                Auth::forgetGuards();
                tenancy()->end();
            }

            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1]);
            $this->assertSame(0, DB::table('failed_jobs')->count(), Artisan::output());

            foreach (['gr-csv', 'gr-xlsx'] as $id) {
                tenancy()->initialize($id);

                $gr = GoodsReceipts::sole();
                $this->assertSame('draft', $gr->status);
                $this->assertSame(0, Stock::count());

                // Opsi A: GoodsReceiptsItem dibuat otomatis dan qty_received tersinkron ke 2 SN valid.
                $grItem = GoodsReceiptsItem::sole();
                $this->assertSame(2, (int) $grItem->qty_received);
                $this->assertSame(['SN-IMP-001', 'SN-IMP-002'], $grItem->serials()->orderBy('serial_number')->pluck('serial_number')->all());
                $this->assertSame(['Box A', 'Box A'], $grItem->serials()->orderBy('serial_number')->pluck('note')->all());

                $import = Import::where('importer', GoodsReceiptSerialImporter::class)->sole();
                $this->assertSame(2, $import->successful_rows);
                $this->assertSame(10, $import->processed_rows);
                $this->assertSame(8, $import->failedRows()->count());

                $errors = $import->failedRows()->pluck('validation_error')->implode(' ');
                $this->assertStringContainsString('exceeds remaining Purchase Order quantity', $errors);
                $this->assertStringContainsString('already listed in Goods Receipt', $errors);
                $this->assertStringContainsString('available in branch "Other Branch"', $errors);
                $this->assertStringContainsString('status "sold"', $errors);
                $this->assertStringContainsString('registered to another product variant', $errors);
                $this->assertStringContainsString('not listed on Purchase Order', $errors);
                $this->assertStringContainsString('Only serialized products can be imported', $errors);
                $this->assertStringContainsString('do not track stock', $errors);

                // Post GR hasil import -> seluruh SN masuk ke product_serials & pivot stock_movement_serials.
                Filament::setCurrentPanel(Filament::getPanel('tenant'));
                GoodsReceiptActionStatus::confirmAction($gr);
                $this->assertSame('posted', $gr->fresh()->status);
                $this->assertSame(2, (int) Stock::sum('stock'));
                $this->assertSame(
                    ['SN-IMP-001', 'SN-IMP-002'],
                    ProductSerial::whereIn('serial_number', ['SN-IMP-001', 'SN-IMP-002'])->orderBy('serial_number')->pluck('serial_number')->all()
                );
                $this->assertSame(2, StockMovement::where('source_type', 'purchase')->where('source_id', $gr->id)->sole()->productSerials()->count());

                tenancy()->end();
            }
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    public function test_goods_receipt_serial_import_enforces_data_import_and_purchase_order_feature_gates(): void
    {
        $this->bootCentralTables();
        $files = [];

        try {
            // Tenant dengan PURCHASE_ORDER aktif tetapi DATA_IMPORT nonaktif.
            $ctx = $this->createTenantWorkspace('gr-no-import', $files, features: ['purchase_order']);

            $po = PurchaseOrder::create([
                'code' => 'PO-GATE', 'branch_id' => $ctx['mainId'], 'supplier_id' => $ctx['supplierId'],
                'created_by' => $ctx['user']->id, 'date' => now()->toDateString(), 'status' => 'confirmed', 'total' => 1000,
            ]);
            PurchaseOrderItem::create([
                'purchase_order_id' => $po->id, 'product_id' => $ctx['pPhone'], 'product_variant_id' => $ctx['vBlk'],
                'qty' => 1, 'qty_received' => 0, 'qty_pending' => 1, 'price' => 1000, 'subtotal' => 1000,
            ]);
            $gr = GoodsReceipts::create([
                'code' => 'GR-GATE', 'purchase_order_id' => $po->id, 'received_by' => $ctx['user']->id,
                'date' => now()->toDateString(), 'status' => 'draft',
            ]);

            $action = GoodsReceiptSerialImporter::makeAction($gr);
            $this->assertFalse($action->isAuthorized(), 'Import action must be denied when DATA_IMPORT is disabled.');

            $import = Import::create([
                'file_name' => 'gate.csv', 'file_path' => 'gate.csv',
                'importer' => GoodsReceiptSerialImporter::class, 'total_rows' => 1, 'user_id' => $ctx['user']->id,
            ]);
            $importer = new GoodsReceiptSerialImporter(
                $import,
                ['sku' => 'sku', 'serial_number' => 'serial_number', 'note' => 'note'],
                ['tenant_key' => 'gr-no-import', 'goods_receipt_id' => $gr->id],
            );

            $this->expectException(RowImportFailedException::class);
            $this->expectExceptionMessage('Data Import feature is not active');
            $importer(['sku' => 'IPH-15-BLK', 'serial_number' => 'SN-GATE-1', 'note' => '']);
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    private function fakeTempUpload(string $originalName, string $bytes): TemporaryUploadedFile
    {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $filename = 'test-meta'.base64_encode($originalName).'-.'.$ext;
        Storage::disk('import-test')->put(FileUploadConfiguration::path($filename, false), $bytes);

        return new TemporaryUploadedFile($filename, 'import-test');
    }

    /** @param  list<list<string>>  $rows */
    private function buildXlsxBytes(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'gr-sn-xlsx-');
        try {
            $writer = new XlsxWriter;
            $writer->openToFile($path);
            foreach ($rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }
            $writer->close();

            return (string) file_get_contents($path);
        } finally {
            @unlink($path);
        }
    }

    /** @return list<list<string>> */
    private function readXlsxBytes(string $bytes): array
    {
        $path = tempnam(sys_get_temp_dir(), 'gr-sn-read-');
        try {
            file_put_contents($path, $bytes);
            $reader = new XlsxReader;
            $reader->open($path);
            $rows = [];
            try {
                foreach ($reader->getSheetIterator() as $sheet) {
                    foreach ($sheet->getRowIterator() as $row) {
                        $rows[] = array_map(static fn ($v): string => (string) $v, $row->toArray());
                    }
                    break;
                }
            } finally {
                $reader->close();
            }

            return $rows;
        } finally {
            @unlink($path);
        }
    }
}
