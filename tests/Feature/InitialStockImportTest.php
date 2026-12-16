<?php

namespace Tests\Feature;

use App\Filament\Tenant\Imports\InitialStockImporter;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions\ActionStatus;
use App\Filament\Tenant\Resources\StockOpnames\Pages\CreateStockOpname;
use App\Filament\Tenant\Resources\StockOpnames\Pages\ViewInitialStock;
use App\Filament\Tenant\Resources\Stocks\Pages\ListStocks;
use App\Models\Tenant;
use App\Models\Tenant\Import;
use App\Models\Tenant\Permission;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockMovement;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\StockOpnameItem;
use App\Models\Tenant\User;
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

class InitialStockImportTest extends TestCase
{
    public function test_initial_stock_import_creates_single_draft_stock_opname_supports_review_reupload_and_posts_cleanly(): void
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

        $header = ['branch_code', 'sku', 'quantity', 'note'];
        $rows = [
            ['MAIN', 'SKU-OK', 15, 'Opening stock'],
            ['MAIN', 'SKU-OK', 10, 'Duplicate in same file must fail'],
            ['MAIN', 'SKU-SN', 5, 'Serialized must fail'],
            ['MAIN', 'SKU-SVC', 3, 'Service must fail'],
            ['INACTIVE', 'SKU-OK', 2, 'Inactive branch must fail'],
            ['MISSING', 'SKU-OK', 2, 'Unknown branch must fail'],
            ['MAIN', 'SKU-404', 2, 'Unknown SKU must fail'],
        ];

        $files = [];
        Storage::fake('import-test');
        try {
            foreach (['stock-csv', 'stock-xlsx'] as $id) {
                $files[] = $file = tempnam(database_path(), 'stock-import-');
                DB::table('tenants')->insert([
                    'id' => $id, 'user_id' => 1, 'data' => json_encode(['tenancy_db_name' => basename($file)]),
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

                DB::table('users')->insert(['name' => 'StockAdmin', 'email' => 'stock@example.test', 'password' => 'unused']);
                $user = User::firstOrFail();
                foreach (['create:stock_opname', 'update:stock_opname', 'view:stock_opname'] as $perm) {
                    $user->givePermissionTo(Permission::findOrCreate($perm, 'tenant'));
                }

                DB::table('branches')->insert([
                    ['name' => 'Main Branch', 'code' => 'MAIN', 'phone' => '0811', 'address' => 'HQ', 'is_active' => 1],
                    ['name' => 'Old Branch', 'code' => 'INACTIVE', 'phone' => '0812', 'address' => 'Old', 'is_active' => 0],
                ]);

                $pOk = DB::table('products')->insertGetId(['code' => 'P-OK', 'name' => 'Cable', 'type' => 'product', 'has_sn' => 0]);
                $pOk2 = DB::table('products')->insertGetId(['code' => 'P-OK2', 'name' => 'Charger', 'type' => 'product', 'has_sn' => 0]);
                $pSn = DB::table('products')->insertGetId(['code' => 'P-SN', 'name' => 'Phone', 'type' => 'product', 'has_sn' => 1]);
                $pSvc = DB::table('products')->insertGetId(['code' => 'P-SVC', 'name' => 'Repair', 'type' => 'service', 'has_sn' => 0]);
                DB::table('product_variants')->insert([
                    ['product_id' => $pOk, 'name' => null, 'sku' => 'SKU-OK', 'purchase_price' => 100, 'sale_price' => 200],
                    ['product_id' => $pOk2, 'name' => null, 'sku' => 'SKU-OK2', 'purchase_price' => 150, 'sale_price' => 300],
                    ['product_id' => $pSn, 'name' => null, 'sku' => 'SKU-SN', 'purchase_price' => 1000, 'sale_price' => 2000],
                    ['product_id' => $pSvc, 'name' => null, 'sku' => 'SKU-SVC', 'purchase_price' => 0, 'sale_price' => 500],
                ]);

                Filament::setCurrentPanel(Filament::getPanel('tenant'));
                $this->actingAs($user, 'tenant');
                $createPage = new CreateStockOpname;
                $createPage->cacheInteractsWithHeaderActions();
                $this->assertNotNull($this->findHeaderImportAction($createPage->getCachedHeaderActions(), 'importInitialStock'));

                // State 1 di ListStocks: cabang masih 0 stok & tanpa draft -> dropdown Import menyediakan Initial Stock (Non-SN).
                $page = new ListStocks;
                $page->cacheInteractsWithHeaderActions();
                $action = $this->findHeaderImportAction($page->getCachedHeaderActions(), 'importInitialStock');
                $this->assertNotNull($action);
                $this->assertTrue($action->isAuthorized());

                if ($id === 'stock-xlsx') {
                    $exampleXlsx = TestResponse::fromBaseResponse($action->getModalAction('downloadExampleXlsx')->call())->streamedContent();
                    $this->assertSame($header, $this->readXlsxBytes($exampleXlsx)[0]);
                    $upload = $this->fakeTempUpload('initial-stock.xlsx', $this->buildXlsxBytes([$header, ...$rows]));
                } else {
                    $csv = CsvWriter::fromString()->setDelimiter(';');
                    $csv->insertOne($header);
                    foreach ($rows as $row) {
                        $csv->insertOne(array_map('strval', $row));
                    }
                    $upload = $this->fakeTempUpload('initial-stock.csv', $csv->toString());
                }

                try {
                    $action->data(['file' => $upload, 'columnMap' => array_combine($header, $header)])->call();
                } finally {
                    $upload->delete();
                }
                Auth::forgetGuards();
                tenancy()->end();
            }

            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1]);
            $this->assertSame(0, DB::table('failed_jobs')->count(), Artisan::output());

            foreach (['stock-csv', 'stock-xlsx'] as $id) {
                tenancy()->initialize($id);

                // Sebelum Post Initial Stock: saldo stocks & stock_movements wajib masih 0, semua masuk 1 Draft StockOpname.
                $this->assertSame(0, Stock::count());
                $this->assertSame(0, StockMovement::count());

                $draft = StockOpname::sole();
                $this->assertSame('initial', $draft->type);
                $this->assertSame('draft', $draft->status);
                $this->assertSame(User::firstOrFail()->id, $draft->created_by);
                $this->assertStringStartsWith('SO-', $draft->reference);

                $draftItem = StockOpnameItem::sole();
                $this->assertSame($draft->id, $draftItem->stock_opname_id);
                $this->assertSame(15, (int) $draftItem->actual_qty);
                $this->assertSame(0, (int) $draftItem->system_qty);
                $this->assertSame(15, (int) $draftItem->difference);
                $this->assertSame('Opening stock', $draftItem->note);

                $import = Import::sole();
                $this->assertSame(1, $import->successful_rows);
                $this->assertSame(7, $import->processed_rows);
                $this->assertSame(6, $import->failedRows()->count());

                $errors = $import->failedRows()->pluck('validation_error')->implode(' ');
                $this->assertStringContainsString('already listed in Initial Stock draft', $errors);
                $this->assertStringContainsString('Serial Number Import', $errors);
                $this->assertStringContainsString('do not track stock', $errors);
                $this->assertStringContainsString('Active branch "INACTIVE" was not found.', $errors);
                $this->assertStringContainsString('Active branch "MISSING" was not found.', $errors);
                $this->assertStringContainsString('Active product SKU "SKU-404" was not found.', $errors);

                $notice = json_decode(DB::table('notifications')->sole()->data, true, flags: JSON_THROW_ON_ERROR);
                $this->assertSame('warning', $notice['status'] ?? null);
                $this->assertStringContainsString('Reasons:', $notice['body']);
                $this->assertStringContainsString($id === 'stock-xlsx' ? 'more in failed XLSX)' : 'more in failed CSV)', $notice['body']);
                $this->assertStringContainsString('Saved to Initial Stock draft.', $notice['body']);

                // Verify failure download matches upload format
                $this->flushSession();
                $url = "http://{$id}.example.test".$notice['actions'][0]['url'];
                $this->actingAs(User::firstOrFail(), 'tenant');
                $response = $this->get($url)->assertOk();
                if ($id === 'stock-xlsx') {
                    $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('Content-Type'));
                    $failedRows = $this->readXlsxBytes($response->streamedContent());
                    $this->assertCount(7, $failedRows); // header + 6 failed rows
                } else {
                    $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
                    $this->assertStringContainsString('branch_code;sku;quantity;note;', $response->streamedContent());
                }

                // Request HTTP di atas menutup konteks tenant lewat terminating hook; buka kembali untuk review & batch ke-2.
                tenancy()->initialize($id);

                // State 2 di ListStocks: draft aktif -> Import di ListStocks diganti Review & Post Draft;
                // tombol Import tambahan tersedia langsung di halaman ViewInitialStock terkunci ke cabang draft.
                Filament::setCurrentPanel(Filament::getPanel('tenant'));
                $afterPage = new ListStocks;
                $afterPage->cacheInteractsWithHeaderActions();
                $this->assertNull($this->findHeaderImportAction($afterPage->getCachedHeaderActions(), 'importInitialStock'));

                $viewPage = new ViewInitialStock;
                $viewPage->record = $draft;
                $viewPage->cacheInteractsWithHeaderActions();
                $reviewImportAction = $this->findHeaderImportAction($viewPage->getCachedHeaderActions(), 'importInitialStock');
                $this->assertNotNull($reviewImportAction);
                $this->assertSame($draft->branch_id, $reviewImportAction->getLockedBranchId());

                // Batch ke-2 via ViewInitialStock (tanpa branch_code): SKU lama ditolak, SKU baru melengkapi draft yang sama.
                $batch2 = $this->fakeTempUpload('batch2.csv', "branch_code;sku;quantity;note\n;SKU-OK;15;Duplicate\n;SKU-OK2;8;Second batch\n");
                try {
                    $reviewImportAction->data(['file' => $batch2, 'columnMap' => array_combine($header, $header)])->call();
                } finally {
                    $batch2->delete();
                }
                Auth::forgetGuards();
                tenancy()->end();
            }

            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1]);
            $this->assertSame(0, DB::table('failed_jobs')->count(), Artisan::output());

            tenancy()->initialize('stock-csv');
            $user = User::firstOrFail();
            $this->actingAs($user, 'tenant');

            // Tetap tepat 1 draft dengan 2 item (SKU-OK = 15, SKU-OK2 = 8); saldo stocks masih 0 sebelum Post.
            $draft = StockOpname::sole();
            $this->assertSame(2, $draft->items()->count());
            $this->assertSame(0, Stock::count());

            // Post resmi melalui ActionStatus::initialStockPost() -> stocks & stock_movements (source = StockOpname) aktif.
            ActionStatus::initialStockPost($draft);
            $draft->refresh();
            $this->assertSame('posted', $draft->status);
            $this->assertSame(2, Stock::count());
            $this->assertSame(23, (int) Stock::sum('stock'));
            $this->assertSame(2, StockMovement::where('source_type', StockOpname::class)->where('source_id', $draft->id)->count());

            // Setelah posted: dropdown Import di ViewInitialStock tersembunyi, dan upload ulang langsung ke importer ditolak.
            $postedView = new ViewInitialStock;
            $postedView->record = $draft;
            $postedView->cacheInteractsWithHeaderActions();
            $this->assertNull($this->findHeaderImportAction($postedView->getCachedHeaderActions(), 'importInitialStock'));

            $reupload = $this->fakeTempUpload('after-post.csv', "branch_code;sku;quantity;note\nMAIN;SKU-OK;5;After post\n");
            try {
                InitialStockImporter::makeAction()->data(['file' => $reupload, 'columnMap' => array_combine($header, $header)])->call();
            } finally {
                $reupload->delete();
            }
            Auth::forgetGuards();
            tenancy()->end();

            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1]);
            $this->assertSame(0, DB::table('failed_jobs')->count(), Artisan::output());

            tenancy()->initialize('stock-csv');
            $this->assertSame(23, (int) Stock::sum('stock')); // Saldo tidak berubah setelah posted!
            $postedRejectNotice = json_decode(
                DB::table('notifications')->where('data', 'like', '%0 rows imported, 1 rows failed.%')->sole()->data,
                true,
                flags: JSON_THROW_ON_ERROR,
            );
            $this->assertSame('danger', $postedRejectNotice['status'] ?? null);
            $this->assertStringContainsString('has already been posted', $postedRejectNotice['body']);
            tenancy()->end();
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    public function test_hybrid_branch_scoping_and_draft_eligibility_guards(): void
    {
        $this->app->setLocale('en');
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        require_once database_path('migrations/2019_09_15_000010_create_tenants_table.php');
        (new \CreateTenantsTable)->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);

        $file = tempnam(database_path(), 'stock-branch-');
        try {
            DB::table('tenants')->insert([
                'id' => 'stock-br', 'user_id' => 1, 'data' => json_encode(['tenancy_db_name' => basename($file)]),
            ]);
            tenancy()->initialize('stock-br');
            foreach ([
                '0001_01_01_000000_create_users_table', '2025_11_24_003140_create_permission_tables',
                '2025_12_03_015708_create_branches_table', '2025_12_10_043540_create_units_table',
                '2025_12_10_080126_create_brands_table', '2025_12_10_091521_create_products_table',
                '2025_12_10_125944_create_product_variants_table', '2025_12_11_072644_create_stocks_table',
                '2025_12_11_091602_create_stock_movements_table', '2025_12_11_151157_create_stock_opnames_table',
                '2025_12_11_151218_create_stock_opname_items_table', '2026_08_24_142424_create_settings_table',
                '2026_09_03_122153_create_tenant_feature_limits_table', '2026_09_03_122159_create_tenant_feature_toggles_table',
                '2026_12_05_000001_create_imports_table', '2026_12_05_000002_create_failed_import_rows_table',
            ] as $migration) {
                (require database_path("migrations/tenant/{$migration}.php"))->up();
            }

            DB::table('tenant_feature_limits')->insert([
                'feature_code' => 'data_import', 'feature_type' => 'boolean', 'max_value' => '1', 'is_expired' => false, 'synced_at' => now(),
            ]);

            DB::table('users')->insert([
                ['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'unused'],
                ['name' => 'Viewer', 'email' => 'viewer@example.test', 'password' => 'unused'],
            ]);
            $admin = User::where('name', 'Admin')->sole();
            $admin->givePermissionTo(Permission::findOrCreate('create:stock_opname', 'tenant'));
            $admin->givePermissionTo(Permission::findOrCreate('update:stock_opname', 'tenant'));
            $viewer = User::where('name', 'Viewer')->sole();

            $mainId = DB::table('branches')->insertGetId(['name' => 'Main', 'code' => 'MAIN', 'phone' => '0811', 'address' => 'HQ', 'is_active' => 1]);
            $secondId = DB::table('branches')->insertGetId(['name' => 'Second', 'code' => 'SECOND', 'phone' => '0812', 'address' => 'B2', 'is_active' => 1]);
            $activeStockBranchId = DB::table('branches')->insertGetId(['name' => 'Active', 'code' => 'ACTIVE', 'phone' => '0813', 'address' => 'B3', 'is_active' => 1]);

            $productId = DB::table('products')->insertGetId(['code' => 'P-1', 'name' => 'Adapter', 'type' => 'product', 'has_sn' => 0]);
            $variantId = DB::table('product_variants')->insertGetId([
                'product_id' => $productId, 'name' => null, 'sku' => 'SKU-1', 'purchase_price' => 100, 'sale_price' => 200,
            ]);
            DB::table('stocks')->insert([
                'branch_id' => $activeStockBranchId, 'product_id' => $productId, 'product_variant_id' => $variantId, 'stock' => 4,
            ]);

            $import = Import::create([
                'file_name' => 's.csv', 'file_path' => 's.csv', 'importer' => InitialStockImporter::class,
                'total_rows' => 6, 'user_id' => $admin->id,
            ]);
            $map = ['branch_code' => 'branch_code', 'sku' => 'sku', 'quantity' => 'quantity', 'note' => 'note'];

            // 1. Locked active branch + empty branch_code -> creates MAIN draft item
            $locked = new InitialStockImporter($import, $map, ['tenant_key' => 'stock-br', 'locked_branch_id' => $mainId]);
            $locked(['branch_code' => '', 'sku' => 'SKU-1', 'quantity' => '7', 'note' => 'Locked branch']);
            $this->assertSame(7, (int) StockOpnameItem::where('branch_id', $mainId)->sole()->actual_qty);

            // 2. Locked active branch + mismatched branch_code -> rejected
            $mismatch = null;
            try {
                $locked(['branch_code' => 'SECOND', 'sku' => 'SKU-1', 'quantity' => '3', 'note' => 'Cross branch']);
            } catch (RowImportFailedException $e) {
                $mismatch = $e->getMessage();
            }
            $this->assertNotNull($mismatch);
            $this->assertStringContainsString('does not match the selected branch "MAIN"', $mismatch);

            // 3. Owner "All Branches" + dropdown branch_id=SECOND + empty branch_code -> creates SECOND draft item
            $dropdown = new InitialStockImporter($import, $map, ['tenant_key' => 'stock-br', 'locked_branch_id' => null, 'branch_id' => $secondId]);
            $dropdown(['branch_code' => '', 'sku' => 'SKU-1', 'quantity' => '9', 'note' => 'Dropdown branch']);
            $this->assertSame(9, (int) StockOpnameItem::where('branch_id', $secondId)->sole()->actual_qty);

            // 4. Owner "All Branches" + dropdown empty + branch_code empty -> rejected
            $allBranches = new InitialStockImporter($import, $map, ['tenant_key' => 'stock-br', 'locked_branch_id' => null, 'branch_id' => null]);
            $missing = null;
            try {
                $allBranches(['branch_code' => '', 'sku' => 'SKU-1', 'quantity' => '2', 'note' => 'No branch']);
            } catch (RowImportFailedException $e) {
                $missing = $e->getMessage();
            }
            $this->assertNotNull($missing);
            $this->assertStringContainsString('Branch code is required', $missing);

            // 5. Branch already has active stock > 0 -> rejected
            $hasStockErr = null;
            try {
                $allBranches(['branch_code' => 'ACTIVE', 'sku' => 'SKU-1', 'quantity' => '2', 'note' => 'Has stock']);
            } catch (RowImportFailedException $e) {
                $hasStockErr = $e->getMessage();
            }
            $this->assertNotNull($hasStockErr);
            $this->assertStringContainsString('already has an active stock balance', $hasStockErr);

            // 6. Unauthorized user (lacks create/update stock_opname) -> rejected
            $viewerImport = Import::create([
                'file_name' => 'v.csv', 'file_path' => 'v.csv', 'importer' => InitialStockImporter::class,
                'total_rows' => 1, 'user_id' => $viewer->id,
            ]);
            $unauth = new InitialStockImporter($viewerImport, $map, ['tenant_key' => 'stock-br', 'locked_branch_id' => $mainId]);
            $denied = null;
            try {
                $unauth(['branch_code' => '', 'sku' => 'SKU-1', 'quantity' => '1', 'note' => 'Denied']);
            } catch (RowImportFailedException $e) {
                $denied = $e->getMessage();
            }
            $this->assertNotNull($denied);
            $this->assertStringContainsString('permission to update Initial Stock draft', $denied);
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            @unlink($file);
        }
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
        $path = tempnam(sys_get_temp_dir(), 'stock-xlsx-');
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
        $path = tempnam(sys_get_temp_dir(), 'read-stock-xlsx-');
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
