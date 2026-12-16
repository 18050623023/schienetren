<?php

namespace Tests\Feature;

use App\Filament\Tenant\Imports\StockAdjustmentSerialImporter;
use App\Filament\Tenant\Resources\Stocks\Pages\ListStocks;
use App\Models\Tenant;
use App\Models\Tenant\Import;
use App\Models\Tenant\Permission;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockMovement;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\User;
use App\Services\Stock\StockAdjustmentService;
use Exception;
use Filament\Actions\ActionGroup;
use Filament\Actions\ImportAction;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Facades\Filament;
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
use Tests\TestCase;

class StockAdjustmentSerialImportTest extends TestCase
{
    public function test_stock_adjustment_serial_import_handles_csv_xlsx_default_reason_and_protections(): void
    {
        $this->app->setLocale('en');
        config(['queue.default' => 'database', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->migrateCentralTables();

        $header = ['branch_code', 'sku', 'serial_number', 'reason', 'note'];
        $rows = [
            ['MAIN', 'IPH-15-BLK', 'SN-ADD-001', '', 'Found in rack'],
            ['', 'IPH-15-BLK', 'SN-ADD-002', 'Pembelian Kas Eceran', 'Cash receipt #12'],
            ['MAIN', 'IPH-15-BLK', 'SN-ADD-001', '', 'Duplicate in same file'],
            ['MAIN', 'IPH-15-BLK', 'SN-OTHER-VAR', '', 'Registered to another variant'],
            ['MAIN', 'IPH-15-BLK', 'SN-OTHER-BR', '', 'Available in another branch'],
            ['MAIN', 'IPH-15-BLK', 'SN-SOLD', '', 'Historical sold SN'],
            ['MAIN', 'IPH-15-BLK', 'SN-USED', '', 'Historical used SN'],
            ['MAIN', 'SKU-NON-SN', 'SN-NON-SN', '', 'Non-SN product must fail'],
            ['MAIN', 'SKU-SVC', 'SN-SVC', '', 'Service must fail'],
            ['BR2', 'IPH-15-BLK', 'SN-MISMATCH', '', 'Mismatched branch_code'],
        ];

        $files = [];
        Storage::fake('import-test');
        try {
            foreach (['adj-csv', 'adj-xlsx'] as $id) {
                $files[] = $file = tempnam(database_path(), 'adj-sn-');
                $this->bootTenant($id, $file);

                DB::table('users')->insert(['name' => 'StockAdmin', 'email' => 'stock@example.test', 'password' => 'unused']);
                $user = User::firstOrFail();
                foreach (['create:stock', 'update:stock', 'view:stock'] as $perm) {
                    $user->givePermissionTo(Permission::findOrCreate($perm, 'tenant'));
                }

                $mainId = DB::table('branches')->insertGetId(['name' => 'Main Branch', 'code' => 'MAIN', 'phone' => '0811', 'address' => 'HQ', 'is_active' => 1]);
                $otherBranchId = DB::table('branches')->insertGetId(['name' => 'Other Branch', 'code' => 'BR2', 'phone' => '0812', 'address' => 'B2', 'is_active' => 1]);

                $pPhone = DB::table('products')->insertGetId(['code' => 'IPH-15', 'name' => 'iPhone 15', 'type' => 'product', 'has_sn' => 1]);
                $pCable = DB::table('products')->insertGetId(['code' => 'KBL-1', 'name' => 'Cable', 'type' => 'product', 'has_sn' => 0]);
                $pSvc = DB::table('products')->insertGetId(['code' => 'SVC-1', 'name' => 'Service', 'type' => 'service', 'has_sn' => 0]);

                $vBlk = DB::table('product_variants')->insertGetId(['product_id' => $pPhone, 'name' => 'Black', 'sku' => 'IPH-15-BLK', 'purchase_price' => 1000, 'sale_price' => 1500]);
                $vBlu = DB::table('product_variants')->insertGetId(['product_id' => $pPhone, 'name' => 'Blue', 'sku' => 'IPH-15-BLU', 'purchase_price' => 1000, 'sale_price' => 1500]);
                DB::table('product_variants')->insert([
                    ['product_id' => $pCable, 'name' => null, 'sku' => 'SKU-NON-SN', 'purchase_price' => 10, 'sale_price' => 20],
                    ['product_id' => $pSvc, 'name' => null, 'sku' => 'SKU-SVC', 'purchase_price' => 0, 'sale_price' => 50],
                ]);

                // Cabang MAIN sudah operasional (posted Initial Stock + saldo awal 1)
                StockOpname::create([
                    'branch_id' => $mainId, 'reference' => 'SO-INIT-0001', 'date' => now(),
                    'type' => 'initial', 'status' => 'posted', 'created_by' => $user->id,
                    'posted_by' => $user->id, 'posted_at' => now(),
                ]);
                Stock::create([
                    'branch_id' => $mainId, 'product_id' => $pPhone, 'product_variant_id' => $vBlk, 'stock' => 1,
                ]);
                DB::table('product_serials')->insert([
                    ['branch_id' => $mainId, 'product_variant_id' => $vBlk, 'serial_number' => 'SN-INIT-001', 'status' => 'available'],
                    ['branch_id' => $otherBranchId, 'product_variant_id' => $vBlu, 'serial_number' => 'SN-OTHER-VAR', 'status' => 'available'],
                    ['branch_id' => $otherBranchId, 'product_variant_id' => $vBlk, 'serial_number' => 'SN-OTHER-BR', 'status' => 'available'],
                    ['branch_id' => $mainId, 'product_variant_id' => $vBlk, 'serial_number' => 'SN-SOLD', 'status' => 'sold'],
                    ['branch_id' => $mainId, 'product_variant_id' => $vBlk, 'serial_number' => 'SN-USED', 'status' => 'used'],
                ]);

                Filament::setCurrentPanel(Filament::getPanel('tenant'));
                $this->actingAs($user, 'tenant');
                session(['current_branch_id' => $mainId]);

                // Ambil action Import Stock In (SN) dari header ListStocks State 3
                $listPage = new ListStocks;
                $listPage->cacheInteractsWithHeaderActions();
                $importAction = $this->findHeaderImportAction($listPage->getCachedHeaderActions(), 'importStockAdjustmentSerials');
                $this->assertNotNull($importAction);
                $this->assertSame($mainId, $importAction->getLockedBranchId());

                if ($id === 'adj-xlsx') {
                    $exampleXlsx = TestResponse::fromBaseResponse($importAction->getModalAction('downloadExampleXlsx')->call())->streamedContent();
                    $this->assertSame($header, $this->readXlsxBytes($exampleXlsx)[0]);
                    $upload = $this->fakeTempUpload('stock-in-sn.xlsx', $this->buildXlsxBytes([$header, ...$rows]));
                } else {
                    $csv = CsvWriter::fromString()->setDelimiter(';');
                    $csv->insertOne($header);
                    foreach ($rows as $row) {
                        $csv->insertOne($row);
                    }
                    $upload = $this->fakeTempUpload('stock-in-sn.csv', $csv->toString());
                }

                try {
                    $importAction->data([
                        'file' => $upload,
                        'columnMap' => array_combine($header, $header),
                        'default_reason' => 'Barang Ditemukan Kembali',
                    ])->call();
                } finally {
                    $upload->delete();
                }

                session()->forget('current_branch_id');
                Auth::forgetGuards();
                tenancy()->end();
            }

            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1]);
            $this->assertSame(0, DB::table('failed_jobs')->count(), Artisan::output());

            foreach (['adj-csv', 'adj-xlsx'] as $id) {
                tenancy()->initialize($id);

                $user = User::firstOrFail();
                $import = Import::where('importer', StockAdjustmentSerialImporter::class)->sole();
                $this->assertSame(2, $import->successful_rows);
                $this->assertSame(10, $import->processed_rows);
                $this->assertSame(8, $import->failedRows()->count());

                // Saldo stok bertambah tepat +2 (1 -> 3), 2 SN baru terdaftar 'available'
                $stock = Stock::sole();
                $this->assertSame(3, (int) $stock->stock);
                $this->assertSame(
                    ['SN-ADD-001', 'SN-ADD-002', 'SN-INIT-001'],
                    ProductSerial::where('branch_id', $stock->branch_id)
                        ->where('status', 'available')
                        ->orderBy('serial_number')
                        ->pluck('serial_number')
                        ->all()
                );

                // Verifikasi 2 StockMovement ('in', manual_adjustment) + pivot stock_movement_serials + default/override reason
                $movements = StockMovement::with('productSerials')->orderBy('id')->get();
                $this->assertCount(2, $movements);
                $this->assertSame('in', $movements[0]->direction);
                $this->assertSame(1, (int) $movements[0]->quantity);
                $this->assertSame('manual_adjustment', $movements[0]->source_type);
                $this->assertSame($user->id, (int) $movements[0]->source_id);
                $this->assertSame('[Import Stock In (SN)] Barang Ditemukan Kembali: Found in rack', $movements[0]->note);
                $this->assertSame(['SN-ADD-001'], $movements[0]->productSerials->pluck('serial_number')->all());

                $this->assertSame('[Import Stock In (SN)] Pembelian Kas Eceran: Cash receipt #12', $movements[1]->note);
                $this->assertSame(['SN-ADD-002'], $movements[1]->productSerials->pluck('serial_number')->all());

                // Verifikasi seluruh alasan penolakan tercatat di failed_import_rows
                $errors = $import->failedRows()->pluck('validation_error')->implode(' | ');
                $this->assertStringContainsString("Serial number 'SN-ADD-001' is already registered and available in this branch.", $errors);
                $this->assertStringContainsString('Serial number "SN-OTHER-VAR" is already registered to another product variant.', $errors);
                $this->assertStringContainsString("Serial number 'SN-OTHER-BR' is currently available in branch 'Other Branch'.", $errors);
                $this->assertStringContainsString("Serial number 'SN-SOLD' is already marked as sold", $errors);
                $this->assertStringContainsString("Serial number 'SN-USED' cannot be reactivated because its current status is 'used'.", $errors);
                $this->assertStringContainsString('Only serialized products can be imported via Import Stock In (SN).', $errors);
                $this->assertStringContainsString('Service items do not track stock.', $errors);
                $this->assertStringContainsString('Branch "BR2" does not match the selected branch "MAIN".', $errors);

                // Verifikasi notifikasi warning & unduhan baris gagal mengikuti format upload
                $notice = json_decode(DB::table('notifications')->sole()->data, true, flags: JSON_THROW_ON_ERROR);
                $this->assertSame('warning', $notice['status'] ?? null);

                $this->flushSession();
                $url = "http://{$id}.example.test".$notice['actions'][0]['url'];
                $this->actingAs($user, 'tenant');
                $response = $this->get($url)->assertOk();
                if ($id === 'adj-xlsx') {
                    $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('Content-Type'));
                    $this->assertCount(9, $this->readXlsxBytes($response->streamedContent())); // header + 8 failed rows
                } else {
                    $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
                    $this->assertStringContainsString('branch_code;sku;serial_number;reason;note;', $response->streamedContent());
                }

                // Request HTTP di atas menutup konteks tenant lewat terminating hook; buka kembali untuk uji idempotensi.
                tenancy()->initialize($id);

                // Idempotensi unggah ulang: SN-ADD-001 yang sudah tersedia harus ditolak dan saldo tidak bertambah
                $reuploadFailed = false;
                try {
                    (new StockAdjustmentSerialImporter(
                        $import,
                        array_combine($header, $header),
                        ['tenant_key' => $id, 'locked_branch_id' => $stock->branch_id, 'default_reason' => 'Koreksi Fisik Lebih'],
                    ))(['branch_code' => 'MAIN', 'sku' => 'IPH-15-BLK', 'serial_number' => 'SN-ADD-001', 'reason' => '', 'note' => 'Re-upload']);
                } catch (RowImportFailedException $e) {
                    $reuploadFailed = str_contains($e->getMessage(), 'already registered and available in this branch');
                }
                $this->assertTrue($reuploadFailed);
                $this->assertSame(3, (int) $stock->fresh()->stock);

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

    public function test_stock_adjustment_serial_import_enforces_operational_branch_guards_rbac_and_service_uniqueness(): void
    {
        $this->app->setLocale('en');
        $this->migrateCentralTables();

        $file = tempnam(database_path(), 'adj-guard-');
        try {
            $this->bootTenant('adj-guard', $file);

            DB::table('users')->insert([
                ['name' => 'StockAdmin', 'email' => 'admin@example.test', 'password' => 'unused'],
                ['name' => 'Viewer', 'email' => 'viewer@example.test', 'password' => 'unused'],
                ['name' => 'CreatorOnly', 'email' => 'creator@example.test', 'password' => 'unused'],
            ]);
            $admin = User::where('email', 'admin@example.test')->firstOrFail();
            $viewer = User::where('email', 'viewer@example.test')->firstOrFail();
            $creatorOnly = User::where('email', 'creator@example.test')->firstOrFail();

            $permCreate = Permission::findOrCreate('create:stock', 'tenant');
            $permUpdate = Permission::findOrCreate('update:stock', 'tenant');
            $permView = Permission::findOrCreate('view:stock', 'tenant');
            $admin->givePermissionTo([$permCreate, $permUpdate, $permView]);
            $viewer->givePermissionTo([$permView]);
            $creatorOnly->givePermissionTo([$permCreate, $permView]);

            $opBranchId = DB::table('branches')->insertGetId(['name' => 'Legacy Operational', 'code' => 'OP', 'phone' => '0811', 'address' => 'A', 'is_active' => 1]);
            $freshBranchId = DB::table('branches')->insertGetId(['name' => 'Fresh Branch', 'code' => 'FRESH', 'phone' => '0812', 'address' => 'B', 'is_active' => 1]);
            $draftBranchId = DB::table('branches')->insertGetId(['name' => 'Draft Branch', 'code' => 'DRAFT', 'phone' => '0813', 'address' => 'C', 'is_active' => 1]);

            $pPhone = DB::table('products')->insertGetId(['code' => 'IPH-16', 'name' => 'iPhone 16', 'type' => 'product', 'has_sn' => 1]);
            $pCable = DB::table('products')->insertGetId(['code' => 'KBL-2', 'name' => 'Cable 2', 'type' => 'product', 'has_sn' => 0]);
            $vA = DB::table('product_variants')->insertGetId(['product_id' => $pPhone, 'name' => 'Variant A', 'sku' => 'IPH-16-A', 'purchase_price' => 1000, 'sale_price' => 1500]);
            $vB = DB::table('product_variants')->insertGetId(['product_id' => $pPhone, 'name' => 'Variant B', 'sku' => 'IPH-16-B', 'purchase_price' => 1000, 'sale_price' => 1500]);
            $vCable = DB::table('product_variants')->insertGetId(['product_id' => $pCable, 'name' => null, 'sku' => 'KBL-2-DEF', 'purchase_price' => 10, 'sale_price' => 20]);

            // OP: cabang operasional legacy (punya saldo aktif pada produk lain, tanpa posted initial stock)
            Stock::create(['branch_id' => $opBranchId, 'product_id' => $pCable, 'product_variant_id' => $vCable, 'stock' => 5]);

            // DRAFT: cabang masih punya Draft Initial Stock
            StockOpname::create([
                'branch_id' => $draftBranchId, 'reference' => 'SO-DRAFT-0001', 'date' => now(),
                'type' => 'initial', 'status' => 'draft', 'created_by' => $admin->id,
            ]);

            Filament::setCurrentPanel(Filament::getPanel('tenant'));
            $this->actingAs($admin, 'tenant');

            // Cek visibilitas ListStocks: State 1 (FRESH) & State 2 (DRAFT) menyembunyikan Import Stock In (SN),
            // sedangkan State 3 (OP) & Mode All Branches menampilkannya.
            session(['current_branch_id' => $freshBranchId]);
            $pageFresh = new ListStocks;
            $pageFresh->cacheInteractsWithHeaderActions();
            $this->assertNull($this->findHeaderImportAction($pageFresh->getCachedHeaderActions(), 'importStockAdjustmentSerials'));

            session(['current_branch_id' => $draftBranchId]);
            $pageDraft = new ListStocks;
            $pageDraft->cacheInteractsWithHeaderActions();
            $this->assertNull($this->findHeaderImportAction($pageDraft->getCachedHeaderActions(), 'importStockAdjustmentSerials'));

            session(['current_branch_id' => $opBranchId]);
            $pageOp = new ListStocks;
            $pageOp->cacheInteractsWithHeaderActions();
            $opAction = $this->findHeaderImportAction($pageOp->getCachedHeaderActions(), 'importStockAdjustmentSerials');
            $this->assertNotNull($opAction);
            $this->assertSame($opBranchId, $opAction->getLockedBranchId());

            session()->forget('current_branch_id');
            $pageAll = new ListStocks;
            $pageAll->cacheInteractsWithHeaderActions();
            $allAction = $this->findHeaderImportAction($pageAll->getCachedHeaderActions(), 'importStockAdjustmentSerials');
            $this->assertNotNull($allAction);
            $this->assertNull($allAction->getLockedBranchId());

            // Pemisah tegas terhadap Initial Stock: FRESH & DRAFT wajib ditolak importer
            $columnMap = ['branch_code' => 'branch_code', 'sku' => 'sku', 'serial_number' => 'serial_number', 'reason' => 'reason', 'note' => 'note'];
            $adminImport = Import::create([
                'file_name' => 'adj.csv', 'file_path' => 'adj.csv',
                'importer' => StockAdjustmentSerialImporter::class, 'total_rows' => 1, 'user_id' => $admin->id,
            ]);

            $this->assertRowFails(
                fn () => (new StockAdjustmentSerialImporter($adminImport, $columnMap, ['tenant_key' => 'adj-guard']))([
                    'branch_code' => 'FRESH', 'sku' => 'IPH-16-A', 'serial_number' => 'SN-FRESH-1', 'reason' => '', 'note' => '',
                ]),
                'has not completed Initial Stock setup yet'
            );

            $this->assertRowFails(
                fn () => (new StockAdjustmentSerialImporter($adminImport, $columnMap, ['tenant_key' => 'adj-guard']))([
                    'branch_code' => 'DRAFT', 'sku' => 'IPH-16-A', 'serial_number' => 'SN-DRAFT-1', 'reason' => '', 'note' => '',
                ]),
                'has an unposted Initial Stock draft'
            );

            // Hybrid multi-branch tanpa target branch & tanpa branch_code wajib ditolak
            $this->assertRowFails(
                fn () => (new StockAdjustmentSerialImporter($adminImport, $columnMap, ['tenant_key' => 'adj-guard']))([
                    'branch_code' => '', 'sku' => 'IPH-16-A', 'serial_number' => 'SN-NO-BR', 'reason' => '', 'note' => '',
                ]),
                'Branch code is required when no target branch is selected.'
            );

            // RBAC: Viewer (tanpa create:stock / update:stock) tidak berwenang di UI maupun worker
            $this->actingAs($viewer, 'tenant');
            $this->assertFalse(StockAdjustmentSerialImporter::makeAction()->isAuthorized());
            $viewerImport = Import::create([
                'file_name' => 'viewer.csv', 'file_path' => 'viewer.csv',
                'importer' => StockAdjustmentSerialImporter::class, 'total_rows' => 1, 'user_id' => $viewer->id,
            ]);
            $this->assertRowFails(
                fn () => (new StockAdjustmentSerialImporter($viewerImport, $columnMap, ['tenant_key' => 'adj-guard']))([
                    'branch_code' => 'OP', 'sku' => 'IPH-16-A', 'serial_number' => 'SN-VIEWER-1', 'reason' => '', 'note' => '',
                ]),
                'You do not have permission to create stock balance.'
            );

            // RBAC: CreatorOnly (hanya create:stock) boleh membuat record Stock baru untuk SKU pertama kali,
            // lalu baris ke-2 pada SKU sama ditolak karena butuh update:stock.
            $creatorImport = Import::create([
                'file_name' => 'creator.csv', 'file_path' => 'creator.csv',
                'importer' => StockAdjustmentSerialImporter::class, 'total_rows' => 2, 'user_id' => $creatorOnly->id,
            ]);
            (new StockAdjustmentSerialImporter($creatorImport, $columnMap, ['tenant_key' => 'adj-guard']))([
                'branch_code' => 'OP', 'sku' => 'IPH-16-A', 'serial_number' => 'SN-OP-001', 'reason' => '', 'note' => '',
            ]);
            $this->assertSame(1, (int) Stock::where('branch_id', $opBranchId)->where('product_variant_id', $vA)->value('stock'));
            // Default fallback reason saat opsi default_reason tidak diisi adalah Koreksi Fisik Lebih
            $this->assertSame('[Import Stock In (SN)] Koreksi Fisik Lebih', StockMovement::latest('id')->value('note'));

            $this->assertRowFails(
                fn () => (new StockAdjustmentSerialImporter($creatorImport, $columnMap, ['tenant_key' => 'adj-guard']))([
                    'branch_code' => 'OP', 'sku' => 'IPH-16-A', 'serial_number' => 'SN-OP-002', 'reason' => '', 'note' => '',
                ]),
                'You do not have permission to update stock balance.'
            );

            // Perketatan langsung di StockAdjustmentService::adjust(): SN-OP-001 (milik Variant A)
            // tidak boleh didaftarkan ke Variant B meskipun dipanggil manual di luar importer.
            $crossVariantBlocked = false;
            try {
                app(StockAdjustmentService::class)->adjust(
                    branchId: $opBranchId,
                    productId: $pPhone,
                    variantId: $vB,
                    direction: 'in',
                    quantity: 1,
                    reason: 'Koreksi Fisik Lebih',
                    newSerialNumbers: ['SN-OP-001'],
                    sourceId: $admin->id,
                );
            } catch (Exception $e) {
                $crossVariantBlocked = str_contains($e->getMessage(), 'registered to another product variant');
            }
            $this->assertTrue($crossVariantBlocked);
            $this->assertSame(0, Stock::where('branch_id', $opBranchId)->where('product_variant_id', $vB)->count());
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            @unlink($file);
        }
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
            '0001_01_01_000000_create_users_table', '2025_11_24_003140_create_permission_tables',
            '2025_12_03_015708_create_branches_table', '2025_12_10_043540_create_units_table',
            '2025_12_10_080126_create_brands_table', '2025_12_10_091521_create_products_table',
            '2025_12_10_125944_create_product_variants_table', '2025_12_11_072644_create_stocks_table',
            '2025_12_11_082515_create_product_serials_table', '2025_12_11_091602_create_stock_movements_table',
            '2025_12_11_151157_create_stock_opnames_table', '2025_12_11_151218_create_stock_opname_items_table',
            '2025_12_11_151230_create_stock_opname_item_serials_table', '2026_08_24_142424_create_settings_table',
            '2026_09_03_122153_create_tenant_feature_limits_table', '2026_09_03_122159_create_tenant_feature_toggles_table',
            '2026_12_05_000001_create_imports_table', '2026_12_05_000002_create_failed_import_rows_table',
            '2026_12_05_000003_create_notifications_table',
        ] as $migration) {
            (require database_path("migrations/tenant/{$migration}.php"))->up();
        }

        DB::table('tenant_feature_limits')->insert([
            'feature_code' => 'data_import', 'feature_type' => 'boolean', 'max_value' => '1', 'is_expired' => false, 'synced_at' => now(),
        ]);
    }

    private function assertRowFails(callable $fn, string $expectedMessage): void
    {
        try {
            $fn();
        } catch (RowImportFailedException $e) {
            $this->assertStringContainsString($expectedMessage, $e->getMessage());

            return;
        }

        $this->fail("Expected RowImportFailedException containing [{$expectedMessage}], none thrown.");
    }

    private function findHeaderImportAction(array $headerActions, string $name): ?ImportAction
    {
        foreach ($headerActions as $action) {
            if ($action instanceof ActionGroup) {
                if (! $action->isVisible()) {
                    continue;
                }
                foreach ($action->getFlatActions() as $child) {
                    if ($child instanceof ImportAction && $child->getName() === $name && $child->isVisible()) {
                        return $child;
                    }
                }
            } elseif ($action instanceof ImportAction && $action->getName() === $name && $action->isVisible()) {
                return $action;
            }
        }

        return null;
    }

    private function fakeTempUpload(string $originalName, string $contents): TemporaryUploadedFile
    {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $filename = 'test-meta'.base64_encode($originalName).'-.'.$ext;
        Storage::disk('import-test')->put(FileUploadConfiguration::path($filename, false), $contents);

        return new TemporaryUploadedFile($filename, 'import-test');
    }

    /**
     * @param  list<list<mixed>>  $rows
     */
    private function buildXlsxBytes(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'adj-xlsx-');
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

    /**
     * @return list<list<mixed>>
     */
    private function readXlsxBytes(string $bytes): array
    {
        $path = tempnam(sys_get_temp_dir(), 'read-adj-xlsx-');
        file_put_contents($path, $bytes);
        try {
            $reader = new XlsxReader;
            $reader->open($path);
            $rows = [];
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->toArray();
                }
                break;
            }
            $reader->close();

            return $rows;
        } finally {
            @unlink($path);
        }
    }
}
