<?php

namespace Tests\Feature;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Imports\InitialSerialImporter;
use App\Filament\Tenant\Imports\InitialStockImporter;
use App\Filament\Tenant\Imports\ProductImporter;
use App\Filament\Tenant\Imports\StockAdjustmentSerialImporter;
use App\Filament\Tenant\Pages\Settings\Actions\ResolveAvailableFeatures;
use App\Filament\Tenant\Resources\Products\Pages\ListProducts;
use App\Filament\Tenant\Resources\StockOpnames\Pages\CreateStockOpname;
use App\Filament\Tenant\Resources\StockOpnames\Pages\ViewInitialStock;
use App\Filament\Tenant\Resources\Stocks\Pages\ListStocks;
use App\Models\Tenant;
use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\Import;
use App\Models\Tenant\Permission;
use App\Models\Tenant\Product;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\ImportAction;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DataImportFeatureToggleTest extends TestCase
{
    public function test_data_import_toggle_gates_all_ui_actions_templates_and_workers_across_central_and_tenant_layers(): void
    {
        $this->app->setLocale('en');
        $this->migrateCentralTables();

        $files = [];
        try {
            // 1. Tenant mode service (cek kedua lapis: tenant_feature_limits & tenant_feature_toggles)
            $files[] = $serviceFile = tempnam(database_path(), 'toggle-svc-');
            $this->bootTenant('toggle-svc', $serviceFile, 'service');

            DB::table('users')->insert([
                ['name' => 'FullAdmin', 'email' => 'admin@example.test', 'password' => 'unused'],
                ['name' => 'NoPerm', 'email' => 'viewer@example.test', 'password' => 'unused'],
            ]);
            $admin = User::where('email', 'admin@example.test')->sole();
            $viewer = User::where('email', 'viewer@example.test')->sole();
            foreach (['create:product', 'update:product', 'create:stock_opname', 'update:stock_opname', 'view:stock_opname', 'create:stock', 'update:stock'] as $perm) {
                $admin->givePermissionTo(Permission::findOrCreate($perm, 'tenant'));
            }

            $freshBranchId = DB::table('branches')->insertGetId(['name' => 'Fresh', 'code' => 'FRESH', 'phone' => '0811', 'address' => 'A', 'is_active' => 1]);
            $opBranchId = DB::table('branches')->insertGetId(['name' => 'Operational', 'code' => 'OP', 'phone' => '0812', 'address' => 'B', 'is_active' => 1]);
            $draftBranchId = DB::table('branches')->insertGetId(['name' => 'Draft', 'code' => 'DRAFT', 'phone' => '0813', 'address' => 'C', 'is_active' => 1]);

            $pNonSn = DB::table('products')->insertGetId(['code' => 'P-NSN', 'name' => 'Cable', 'type' => 'product', 'has_sn' => 0]);
            $pSn = DB::table('products')->insertGetId(['code' => 'P-SN', 'name' => 'Phone', 'type' => 'product', 'has_sn' => 1]);
            $vNonSn = DB::table('product_variants')->insertGetId(['product_id' => $pNonSn, 'name' => null, 'sku' => 'SKU-NSN', 'purchase_price' => 10, 'sale_price' => 20]);
            DB::table('product_variants')->insert(['product_id' => $pSn, 'name' => null, 'sku' => 'SKU-SN', 'purchase_price' => 100, 'sale_price' => 200]);

            Stock::create(['branch_id' => $opBranchId, 'product_id' => $pNonSn, 'product_variant_id' => $vNonSn, 'stock' => 5]);
            $draft = StockOpname::create([
                'branch_id' => $draftBranchId, 'reference' => 'SO-INIT-0001', 'date' => now(),
                'type' => 'initial', 'status' => 'draft', 'created_by' => $admin->id,
            ]);

            Filament::setCurrentPanel(Filament::getPanel('tenant'));
            $this->actingAs($admin, 'tenant');

            // A. Lapis Central OFF (belum ada baris data_import di tenant_feature_limits)
            $this->assertFalse(tenant()->hasFeatureCode(TenantFeature::DATA_IMPORT));
            $this->assertImportUiBlocked($freshBranchId, $opBranchId, $draft);
            $this->assertAllFourImportersBlocked($admin, 'toggle-svc');

            // Verifikasi ListStocks State 1 subheading & empty-state tabel tidak menyebut Import saat fitur OFF
            session(['current_branch_id' => $freshBranchId]);
            $listStocksFresh = new ListStocks;
            $this->assertStringNotContainsString('Import Initial Stock', (string) $listStocksFresh->getSubheading());
            $listStocksFresh->bootedInteractsWithTable();
            $this->assertStringNotContainsString('CSV/XLSX', (string) $listStocksFresh->getTable()->getEmptyStateDescription());
            session()->forget('current_branch_id');

            // B. Lapis Central ON -> fitur muncul di ResolveAvailableFeatures (Settings -> Fitur & Modul)
            DB::table('tenant_feature_limits')->insert([
                ['feature_code' => TenantFeature::MAX_PRODUCT->value, 'feature_type' => 'limit', 'max_value' => '100', 'is_expired' => false, 'synced_at' => now()],
                ['feature_code' => TenantFeature::DATA_IMPORT->value, 'feature_type' => 'boolean', 'max_value' => '1', 'is_expired' => false, 'synced_at' => now()],
            ]);
            Tenant::flushFeatureCache();

            $availableCodes = app(ResolveAvailableFeatures::class)->execute()->pluck('feature_code')->all();
            $this->assertContains(TenantFeature::DATA_IMPORT->value, $availableCodes);
            $this->assertTrue(tenant()->hasFeatureCode(TenantFeature::DATA_IMPORT));
            $this->assertImportUiVisible($freshBranchId, $opBranchId, $draft);

            // Subheading & empty-state State 1 kembali menyebut Import / CSV/XLSX saat fitur ON
            session(['current_branch_id' => $freshBranchId]);
            $listStocksFreshOn = new ListStocks;
            $this->assertStringContainsString('Import Initial Stock', (string) $listStocksFreshOn->getSubheading());
            $listStocksFreshOn->bootedInteractsWithTable();
            $this->assertStringContainsString('CSV/XLSX', (string) $listStocksFreshOn->getTable()->getEmptyStateDescription());
            session()->forget('current_branch_id');

            // RBAC user tanpa izin tetap ditolak meskipun DATA_IMPORT aktif
            $this->actingAs($viewer, 'tenant');
            $this->assertFalse(InitialStockImporter::makeAction()->isAuthorized());
            $this->assertFalse(InitialSerialImporter::makeAction()->isAuthorized());
            $this->assertFalse(StockAdjustmentSerialImporter::makeAction()->isAuthorized());
            $this->actingAs($admin, 'tenant');

            // C. Lapis Tenant OFF (Owner mematikan switch di Settings -> tenant_feature_toggles)
            FeatureToggle::updateOrCreate(
                ['feature_code' => TenantFeature::DATA_IMPORT->value],
                ['is_enabled' => false]
            );
            $this->assertFalse(tenant()->hasFeatureCode(TenantFeature::DATA_IMPORT));
            $this->assertImportUiBlocked($freshBranchId, $opBranchId, $draft);
            $this->assertAllFourImportersBlocked($admin, 'toggle-svc');

            // D. Lapis Tenant ON kembali -> seluruh UI kembali aktif
            FeatureToggle::updateOrCreate(
                ['feature_code' => TenantFeature::DATA_IMPORT->value],
                ['is_enabled' => true]
            );
            $this->assertTrue(tenant()->hasFeatureCode(TenantFeature::DATA_IMPORT));
            $this->assertImportUiVisible($freshBranchId, $opBranchId, $draft);

            // Pastikan 0 data tercatat selama semua percobaan blokir di atas
            $this->assertSame(2, Product::count());
            $this->assertSame(0, ProductSerial::count());
            $this->assertSame(0, $draft->items()->count());

            tenancy()->end();

            // 2. Tenant mode retail: DATA_IMPORT tetap tersedia di Settings (bukan serviceOnly)
            $files[] = $retailFile = tempnam(database_path(), 'toggle-rtl-');
            $this->bootTenant('toggle-rtl', $retailFile, 'retail');
            DB::table('tenant_feature_limits')->insert([
                'feature_code' => TenantFeature::DATA_IMPORT->value, 'feature_type' => 'boolean', 'max_value' => '1', 'is_expired' => false, 'synced_at' => now(),
            ]);
            Tenant::flushFeatureCache();
            $this->assertTrue(tenant()->hasFeatureCode(TenantFeature::DATA_IMPORT));
            $this->assertContains(
                TenantFeature::DATA_IMPORT->value,
                app(ResolveAvailableFeatures::class)->execute()->pluck('feature_code')->all()
            );
            tenancy()->end();
        } finally {
            session()->forget('current_branch_id');
            tenancy()->end();
            Tenant::flushFeatureCache();
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    public function test_queue_worker_flushes_static_feature_cache_between_jobs_when_data_import_is_disabled(): void
    {
        $this->app->setLocale('en');
        config(['queue.default' => 'database', 'app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->migrateCentralTables();

        Storage::fake('import-test');
        $file = tempnam(database_path(), 'toggle-queue-');
        try {
            $this->bootTenant('toggle-q', $file, 'service');
            DB::table('users')->insert(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'unused']);
            $user = User::firstOrFail();
            foreach (['create:product', 'update:product'] as $perm) {
                $user->givePermissionTo(Permission::findOrCreate($perm, 'tenant'));
            }
            DB::table('tenant_feature_limits')->insert([
                ['feature_code' => TenantFeature::MAX_PRODUCT->value, 'feature_type' => 'limit', 'max_value' => '100', 'is_expired' => false, 'synced_at' => now()],
                ['feature_code' => TenantFeature::DATA_IMPORT->value, 'feature_type' => 'boolean', 'max_value' => '1', 'is_expired' => false, 'synced_at' => now()],
            ]);
            Tenant::flushFeatureCache();

            $header = ['product_code', 'product_name', 'type', 'brand', 'unit', 'categories', 'has_sn', 'warranty_value', 'warranty_unit', 'variant_name', 'sku', 'purchase_price', 'sale_price'];
            $columnMap = array_combine($header, $header);

            Filament::setCurrentPanel(Filament::getPanel('tenant'));
            $this->actingAs($user, 'tenant');

            // Job 1 (DATA_IMPORT = 1): masuk antrean & sukses -> sekaligus mengisi Tenant::$featureCache
            $page = new ListProducts;
            $page->cacheInteractsWithHeaderActions();
            $action = collect($page->getCachedHeaderActions())->first(fn ($a) => $a instanceof ImportAction);
            $upload1 = $this->fakeTempUpload('job1.csv', implode(';', $header)."\nP-Q1;Produk 1;product;;;;false;;;;SKU-Q1;100;200\n");
            try {
                $action->data(['file' => $upload1, 'columnMap' => $columnMap])->call();
            } finally {
                $upload1->delete();
            }
            Auth::forgetGuards();
            tenancy()->end();

            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1]);
            $this->assertSame(0, DB::table('failed_jobs')->count(), Artisan::output());

            tenancy()->initialize('toggle-q');
            $this->assertSame(1, Product::where('code', 'P-Q1')->count());

            // Siapkan Job 2 sebelum fitur dimatikan di DB (simulasi job telanjur antre sebelum Central mematikan fitur)
            Filament::setCurrentPanel(Filament::getPanel('tenant'));
            $this->actingAs(User::firstOrFail(), 'tenant');
            $page2 = new ListProducts;
            $page2->cacheInteractsWithHeaderActions();
            $action2 = collect($page2->getCachedHeaderActions())->first(fn ($a) => $a instanceof ImportAction);
            $upload2 = $this->fakeTempUpload('job2.csv', implode(';', $header)."\nP-Q2;Produk 2;product;;;;false;;;;SKU-Q2;100;200\n");
            try {
                $action2->data(['file' => $upload2, 'columnMap' => $columnMap])->call();
            } finally {
                $upload2->delete();
            }

            // Matikan data_import langsung di DB TANPA memanggil Tenant::flushFeatureCache() (simulasi proses web terpisah dari worker)
            DB::table('tenant_feature_limits')
                ->where('feature_code', TenantFeature::DATA_IMPORT->value)
                ->update(['max_value' => '0']);
            Auth::forgetGuards();
            tenancy()->end();

            // Worker memproses Job 2 pada proses PHP yang sama -> listener JobProcessing wajib flush cache sehingga Job 2 gagal bersih
            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1]);
            $this->assertSame(0, DB::table('failed_jobs')->count(), Artisan::output());

            tenancy()->initialize('toggle-q');
            $this->assertSame(0, Product::where('code', 'P-Q2')->count());
            $secondImport = Import::orderByDesc('id')->firstOrFail();
            $this->assertSame(0, $secondImport->successful_rows);
            $this->assertSame(1, $secondImport->failedRows()->count());
            $this->assertStringContainsString(
                'The Data Import feature is not active on your subscription plan.',
                (string) $secondImport->failedRows()->sole()->validation_error
            );
            tenancy()->end();
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            @unlink($file);
        }
    }

    private function assertImportUiBlocked(int $freshBranchId, int $opBranchId, StockOpname $draft): void
    {
        // 1. ListProducts: Import katalog tersembunyi & tidak berwenang + download contoh 403
        $productsPage = new ListProducts;
        $productsPage->cacheInteractsWithHeaderActions();
        $productAction = collect($productsPage->getCachedHeaderActions())->first(fn ($a) => $a instanceof ImportAction);
        $this->assertNotNull($productAction);
        $this->assertFalse($productAction->isAuthorized());
        $this->assertFalse($productAction->isVisible());
        $this->assertSame(
            'The Data Import feature is not active on your subscription plan.',
            $productAction->getAuthorizationResponse()->message()
        );
        $this->assertDownloadForbidden(fn () => $productAction->getModalAction('downloadExampleXlsx')->call());
        $this->assertDownloadForbidden(fn () => $productAction->getModalAction('downloadExample')->call());

        // 2. ListStocks State 1: seluruh dropdown ActionGroup Import otomatis tersembunyi
        session(['current_branch_id' => $freshBranchId]);
        $stocksState1 = new ListStocks;
        $stocksState1->cacheInteractsWithHeaderActions();
        $importGroup = collect($stocksState1->getCachedHeaderActions())->first(fn ($a) => $a instanceof ActionGroup);
        $this->assertNotNull($importGroup);
        $this->assertFalse($importGroup->isVisible());

        // 3. ListStocks State 3: tombol Import Stock In (SN) tersembunyi & tidak berwenang
        session(['current_branch_id' => $opBranchId]);
        $stocksState3 = new ListStocks;
        $stocksState3->cacheInteractsWithHeaderActions();
        $adjAction = collect($stocksState3->getCachedHeaderActions())->first(fn ($a) => $a instanceof ImportAction && $a->getName() === 'importStockAdjustmentSerials');
        $this->assertNotNull($adjAction);
        $this->assertFalse($adjAction->isAuthorized());
        $this->assertFalse($adjAction->isVisible());
        session()->forget('current_branch_id');

        // 4. CreateStockOpname & ViewInitialStock: dropdown Import otomatis tersembunyi
        $createPage = new CreateStockOpname;
        $createPage->cacheInteractsWithHeaderActions();
        $createGroup = collect($createPage->getCachedHeaderActions())->first(fn ($a) => $a instanceof ActionGroup);
        $this->assertNotNull($createGroup);
        $this->assertFalse($createGroup->isVisible());

        $viewPage = new ViewInitialStock;
        $viewPage->record = $draft;
        $viewPage->cacheInteractsWithHeaderActions();
        $viewGroup = collect($viewPage->getCachedHeaderActions())->first(fn ($a) => $a instanceof ActionGroup);
        $this->assertNotNull($viewGroup);
        $this->assertFalse($viewGroup->isVisible());
    }

    private function assertImportUiVisible(int $freshBranchId, int $opBranchId, StockOpname $draft): void
    {
        $productsPage = new ListProducts;
        $productsPage->cacheInteractsWithHeaderActions();
        $productAction = collect($productsPage->getCachedHeaderActions())->first(fn ($a) => $a instanceof ImportAction);
        $this->assertTrue($productAction->isAuthorized());
        $this->assertTrue($productAction->isVisible());

        session(['current_branch_id' => $freshBranchId]);
        $stocksState1 = new ListStocks;
        $stocksState1->cacheInteractsWithHeaderActions();
        $importGroup = collect($stocksState1->getCachedHeaderActions())->first(fn ($a) => $a instanceof ActionGroup);
        $this->assertTrue($importGroup->isVisible());

        session(['current_branch_id' => $opBranchId]);
        $stocksState3 = new ListStocks;
        $stocksState3->cacheInteractsWithHeaderActions();
        $adjAction = collect($stocksState3->getCachedHeaderActions())->first(fn ($a) => $a instanceof ImportAction && $a->getName() === 'importStockAdjustmentSerials');
        $this->assertTrue($adjAction->isAuthorized());
        $this->assertTrue($adjAction->isVisible());
        session()->forget('current_branch_id');

        $viewPage = new ViewInitialStock;
        $viewPage->record = $draft;
        $viewPage->cacheInteractsWithHeaderActions();
        $viewGroup = collect($viewPage->getCachedHeaderActions())->first(fn ($a) => $a instanceof ActionGroup);
        $this->assertTrue($viewGroup->isVisible());
    }

    private function assertAllFourImportersBlocked(User $admin, string $tenantKey): void
    {
        $expected = 'The Data Import feature is not active on your subscription plan.';

        $pImport = Import::create(['file_name' => 'p.csv', 'file_path' => 'p.csv', 'importer' => ProductImporter::class, 'total_rows' => 1, 'user_id' => $admin->id]);
        $this->assertRowBlocked(
            fn () => (new ProductImporter($pImport, ['product_code' => 'product_code'], ['tenant_key' => $tenantKey]))(['product_code' => 'NEW-1']),
            $expected
        );

        $sImport = Import::create(['file_name' => 's.csv', 'file_path' => 's.csv', 'importer' => InitialStockImporter::class, 'total_rows' => 1, 'user_id' => $admin->id]);
        $this->assertRowBlocked(
            fn () => (new InitialStockImporter($sImport, ['sku' => 'sku'], ['tenant_key' => $tenantKey]))(['sku' => 'SKU-NSN']),
            $expected
        );

        $snImport = Import::create(['file_name' => 'sn.csv', 'file_path' => 'sn.csv', 'importer' => InitialSerialImporter::class, 'total_rows' => 1, 'user_id' => $admin->id]);
        $this->assertRowBlocked(
            fn () => (new InitialSerialImporter($snImport, ['sku' => 'sku'], ['tenant_key' => $tenantKey]))(['sku' => 'SKU-SN']),
            $expected
        );

        $adjImport = Import::create(['file_name' => 'adj.csv', 'file_path' => 'adj.csv', 'importer' => StockAdjustmentSerialImporter::class, 'total_rows' => 1, 'user_id' => $admin->id]);
        $this->assertRowBlocked(
            fn () => (new StockAdjustmentSerialImporter($adjImport, ['sku' => 'sku'], ['tenant_key' => $tenantKey]))(['sku' => 'SKU-SN']),
            $expected
        );
    }

    private function assertRowBlocked(callable $fn, string $expected): void
    {
        try {
            $fn();
        } catch (RowImportFailedException $e) {
            $this->assertStringContainsString($expected, $e->getMessage());

            return;
        }
        $this->fail("Expected RowImportFailedException containing [{$expected}].");
    }

    private function assertDownloadForbidden(callable $fn): void
    {
        try {
            $fn();
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());

            return;
        }
        $this->fail('Expected 403 HttpException when downloading example template with DATA_IMPORT disabled.');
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

    private function bootTenant(string $id, string $sqlitePath, string $storeMode): void
    {
        DB::table('tenants')->insert([
            'id' => $id,
            'user_id' => 1,
            'store_mode' => $storeMode,
            'data' => json_encode(['tenancy_db_name' => basename($sqlitePath)]),
        ]);
        DB::table('domains')->insert(['tenant_id' => $id, 'domain' => "{$id}.example.test"]);
        tenancy()->initialize($id);

        foreach ([
            '0001_01_01_000000_create_users_table', '2025_11_24_003140_create_permission_tables',
            '2025_12_03_015708_create_branches_table', '2025_12_10_043540_create_units_table',
            '2025_12_10_080126_create_brands_table', '2025_12_10_091521_create_products_table',
            '2025_12_10_095632_create_categories_table', '2025_12_10_125944_create_product_variants_table',
            '2025_12_11_072644_create_stocks_table', '2025_12_11_082515_create_product_serials_table',
            '2025_12_11_091602_create_stock_movements_table', '2025_12_11_151157_create_stock_opnames_table',
            '2025_12_11_151218_create_stock_opname_items_table', '2025_12_11_151230_create_stock_opname_item_serials_table',
            '2026_08_24_142424_create_settings_table', '2026_09_03_122153_create_tenant_feature_limits_table',
            '2026_09_03_122159_create_tenant_feature_toggles_table', '2026_12_05_000001_create_imports_table',
            '2026_12_05_000002_create_failed_import_rows_table', '2026_12_05_000003_create_notifications_table',
        ] as $migration) {
            (require database_path("migrations/tenant/{$migration}.php"))->up();
        }
    }

    private function fakeTempUpload(string $originalName, string $contents): TemporaryUploadedFile
    {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $filename = 'test-meta'.base64_encode($originalName).'-.'.$ext;
        Storage::disk('import-test')->put(FileUploadConfiguration::path($filename, false), $contents);

        return new TemporaryUploadedFile($filename, 'import-test');
    }
}
