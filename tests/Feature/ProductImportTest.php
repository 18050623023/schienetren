<?php

namespace Tests\Feature;

use App\Filament\Tenant\Imports\ProductImporter;
use App\Filament\Tenant\Resources\Products\Pages\ListProducts;
use App\Models\Tenant;
use App\Models\Tenant\Brand;
use App\Models\Tenant\Category;
use App\Models\Tenant\Import;
use App\Models\Tenant\Permission;
use App\Models\Tenant\Product;
use App\Models\Tenant\Unit;
use App\Models\Tenant\User;
use Filament\Actions\ImportAction;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Testing\TestResponse;
use League\Csv\Writer;
use Livewire\Features\SupportFileUploads\FileUploadConfiguration;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    public function test_worker_imports_only_into_the_uploading_tenant_and_reports_failed_rows(): void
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

        $files = [];
        Storage::fake('import-test');
        try {
            foreach (['import-a', 'import-b'] as $id) {
                $files[] = $file = tempnam(database_path(), 'import-test-');
                DB::table('tenants')->insert([
                    'id' => $id, 'user_id' => 1, 'data' => json_encode(['tenancy_db_name' => basename($file)]),
                ]);
                DB::table('domains')->insert(['tenant_id' => $id, 'domain' => "{$id}.example.test"]);
                tenancy()->initialize($id);
                foreach ([
                    '0001_01_01_000000_create_users_table', '2025_11_24_003140_create_permission_tables',
                    '2025_12_10_043540_create_units_table', '2025_12_10_080126_create_brands_table',
                    '2025_12_10_091521_create_products_table', '2025_12_10_095632_create_categories_table',
                    '2025_12_10_125944_create_product_variants_table', '2026_09_03_122153_create_tenant_feature_limits_table',
                    '2026_09_03_122159_create_tenant_feature_toggles_table',
                    '2026_12_05_000001_create_imports_table', '2026_12_05_000002_create_failed_import_rows_table',
                    '2026_12_05_000003_create_notifications_table',
                ] as $migration) {
                    (require database_path("migrations/tenant/{$migration}.php"))->up();
                }
                DB::table('users')->insert(['name' => 'Importer', 'email' => 'import@example.test', 'password' => 'unused']);
                $user = User::firstOrFail();
                $user->givePermissionTo(Permission::findOrCreate('create:product', 'tenant'));
                if ($id === 'import-a') {
                    $user->givePermissionTo(Permission::findOrCreate('update:product', 'tenant'));
                }
                DB::table('categories')->insert(['type' => 'product', 'name' => 'Kabel']);
                DB::table('tenant_feature_limits')->insert([
                    ['feature_code' => 'max_product', 'feature_type' => 'limit', 'max_value' => $id === 'import-a' ? 2 : 1, 'synced_at' => now()],
                    ['feature_code' => 'data_import', 'feature_type' => 'boolean', 'max_value' => '1', 'synced_at' => now()],
                ]);
                $row = [
                    'product_code' => '001', 'product_name' => $id, 'type' => 'product', 'brand' => '', 'unit' => '',
                    'has_sn' => 'FALSE', 'sku' => '0001', 'purchase_price' => '0', 'sale_price' => '100',
                    'categories' => ' Kabel |Kabel ', 'variant_name' => '',
                ];
                $rows = [
                    $row, $row, ['sale_price' => '200', 'categories' => 'Missing'] + $row,
                    ['sku' => '0002'] + $row,
                    ['product_code' => '002'] + $row,
                    ['product_code' => '002', 'sku' => 'S-1', 'type' => 'service', 'categories' => '', 'variant_name' => 'A'] + $row,
                    ['product_code' => '002', 'sku' => 'S-2', 'type' => 'service', 'categories' => '', 'variant_name' => 'B'] + $row,
                    ['product_code' => '003', 'sku' => '003'] + $row,
                ];
                if ($id === 'import-a') {
                    $trashedProductId = DB::table('products')->insertGetId([
                        'code' => 'DEL-1', 'name' => 'Deleted', 'type' => 'product', 'deleted_at' => now(),
                    ]);
                    DB::table('product_variants')->insert([
                        'product_id' => $trashedProductId, 'name' => null, 'sku' => 'DEL-SKU',
                        'purchase_price' => 0, 'sale_price' => 100, 'deleted_at' => now(),
                    ]);
                    array_push(
                        $rows,
                        ['product_code' => 'DEL-1', 'sku' => 'NEW-DEL'] + $row,
                        ['sku' => 'DEL-SKU'] + $row,
                        ['product_code' => '002', 'sku' => '0001', 'type' => 'service', 'categories' => '', 'variant_name' => 'C'] + $row,
                        ['brand' => 'UnknownBrand'] + $row,
                        ['unit' => 'UnknownUnit'] + $row,
                        ['product_code' => '002', 'sku' => 'S-3', 'type' => 'service', 'brand' => 'ForbiddenBrand', 'categories' => '', 'variant_name' => 'D'] + $row,
                    );
                }
                Filament::setCurrentPanel(Filament::getPanel('tenant'));
                $this->actingAs($user, 'tenant');
                $page = new ListProducts;
                $page->cacheInteractsWithHeaderActions();
                $action = collect($page->getCachedHeaderActions())->first(fn ($action) => $action instanceof ImportAction);
                $this->assertTrue($action->isAuthorized());
                $template = TestResponse::fromBaseResponse($action->getModalAction('downloadExample')->call())->streamedContent();
                $this->assertStringContainsString('product_code;product_name;type;brand;unit;categories;has_sn;warranty_value;warranty_unit;variant_name;sku;purchase_price;sale_price', $template);
                $this->assertStringContainsString('KBL-001;"Kabel USB C";product;UGREEN;Pcs;Aksesoris|Kabel;false;12;month;"1 Meter";KBL-001-1M;15000;25000', $template);
                $this->assertStringContainsString('KBL-001;"Kabel USB C";product;UGREEN;Pcs;Aksesoris|Kabel;false;12;month;"2 Meter";KBL-001-2M;20000;35000', $template);
                $header = array_keys($row);
                $csv = Writer::fromString()->setDelimiter($id === 'import-b' ? ';' : ',');
                $csv->insertOne($header);
                foreach ($rows as $values) {
                    $csv->insertOne(array_map(fn ($key) => $values[$key], $header));
                }
                $filename = 'test-meta'.base64_encode('catalog.csv').'-.csv';
                Storage::fake('import-test')->put(FileUploadConfiguration::path($filename, false), $csv->toString());
                $upload = new TemporaryUploadedFile($filename, 'import-test');
                try {
                    $action->data(['file' => $upload, 'columnMap' => array_combine($header, $header)])->call();
                } finally {
                    $upload->delete();
                }
                Auth::forgetGuards();
                tenancy()->end();
            }
            $this->assertSame(2, DB::table('jobs')->count());
            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1]);
            $this->assertSame(0, DB::table('failed_jobs')->count(), Artisan::output());

            foreach (['import-a' => 4, 'import-b' => 1] as $id => $success) {
                tenancy()->initialize($id);
                $product = Product::where('code', '001')->sole();
                $this->assertSame($id, $product->name);
                $this->assertSame('001', $product->code);
                $this->assertSame(['Kabel'], $product->categories()->pluck('name')->all());
                $this->assertSame('0001', $product->variants()->sole()->sku);
                $this->assertEquals(100, $product->variants()->sole()->sale_price);
                $this->assertSame($id === 'import-a' ? 2 : 1, Product::count());
                if ($id === 'import-a') {
                    $service = Product::where('code', '002')->sole();
                    $this->assertEquals(1, $service->has_variant);
                    $this->assertEquals(0, $service->has_sn);
                    $this->assertSame(['A', 'B'], $service->variants()->orderBy('sku')->pluck('name')->all());
                }
                $import = Import::sole();
                $expectedRows = $id === 'import-a' ? 14 : 8;
                $this->assertSame($success, $import->successful_rows);
                $this->assertSame($expectedRows, $import->processed_rows);
                $this->assertNotNull($import->completed_at);
                $this->assertSame($expectedRows - $success, $import->failedRows()->count());
                $errors = $import->failedRows()->pluck('validation_error')->implode(' ');
                $this->assertStringContainsString('maximum limit', $errors);
                $this->assertStringContainsString($id === 'import-a' ? 'Missing' : 'permission', $errors);
                if ($id === 'import-a') {
                    $this->assertStringContainsString('Restore the deleted product', $errors);
                    $this->assertStringContainsString('SKU is deleted or belongs to another product', $errors);
                    $this->assertStringContainsString('brand "UnknownBrand" was not found.', $errors);
                    $this->assertStringContainsString('unit "UnknownUnit" was not found.', $errors);
                    $this->assertStringContainsString('brand field is prohibited', $errors);
                    $this->assertNull(Product::where('code', 'DEL-1')->first());
                }
                $notice = json_decode(DB::table('notifications')->sole()->data, true, flags: JSON_THROW_ON_ERROR);
                $this->assertStringContainsString('Reasons:', $notice['body']);
                $this->assertStringContainsString('failed-rows/download', $notice['actions'][0]['url']);
                if ($id === 'import-a') {
                    $this->assertStringContainsString('more in failed CSV)', $notice['body']);
                    $url = 'http://import-a.example.test'.$notice['actions'][0]['url'];
                    $this->actingAs(User::firstOrFail(), 'tenant');
                    $response = $this->get($url)->assertOk();
                    $failedCsv = $response->streamedContent();
                    $this->assertStringContainsString('product_code;product_name;', $failedCsv);
                    $this->assertStringContainsString('Missing', $failedCsv);
                    // Request HTTP di atas menutup konteks tenant lewat terminating hook; buka kembali untuk query user tenant.
                    tenancy()->initialize($id);
                    DB::table('users')->insert(['name' => 'Reader', 'email' => 'reader@example.test', 'password' => 'unused']);
                    $this->actingAs(User::where('name', 'Reader')->sole(), 'tenant')->get($url)->assertForbidden();
                }
                tenancy()->end();
            }
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            foreach ($files as $file) {
                unlink($file);
            }
        }
    }

    public function test_opt_in_auto_create_masters_respects_permissions_case_insensitivity_and_conflicts(): void
    {
        $this->app->setLocale('en');
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        require_once database_path('migrations/2019_09_15_000010_create_tenants_table.php');
        (new \CreateTenantsTable)->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);

        $file = tempnam(database_path(), 'import-master-');
        try {
            DB::table('tenants')->insert([
                'id' => 'import-m', 'user_id' => 1, 'data' => json_encode(['tenancy_db_name' => basename($file)]),
            ]);
            tenancy()->initialize('import-m');
            foreach ([
                '0001_01_01_000000_create_users_table', '2025_11_24_003140_create_permission_tables',
                '2025_12_10_043540_create_units_table', '2025_12_10_080126_create_brands_table',
                '2025_12_10_091521_create_products_table', '2025_12_10_095632_create_categories_table',
                '2025_12_10_125944_create_product_variants_table', '2026_09_03_122153_create_tenant_feature_limits_table',
                '2026_09_03_122159_create_tenant_feature_toggles_table',
                '2026_12_05_000001_create_imports_table', '2026_12_05_000002_create_failed_import_rows_table',
            ] as $migration) {
                (require database_path("migrations/tenant/{$migration}.php"))->up();
            }
            DB::table('tenant_feature_limits')->insert([
                ['feature_code' => 'max_product', 'feature_type' => 'limit', 'max_value' => 10, 'synced_at' => now()],
                ['feature_code' => 'data_import', 'feature_type' => 'boolean', 'max_value' => '1', 'synced_at' => now()],
            ]);
            DB::table('brands')->insert([
                ['name' => 'TrashedBrand', 'type' => 'product', 'deleted_at' => now()],
                ['name' => 'Samsung', 'type' => 'device', 'deleted_at' => null],
            ]);
            DB::table('users')->insert([
                ['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'unused'],
                ['name' => 'Staff', 'email' => 'staff@example.test', 'password' => 'unused'],
            ]);
            $admin = User::where('name', 'Admin')->sole();
            foreach (['create:product', 'update:product', 'create:brand', 'create:unit', 'create:category'] as $perm) {
                $admin->givePermissionTo(Permission::findOrCreate($perm, 'tenant'));
            }
            $staff = User::where('name', 'Staff')->sole();
            $staff->givePermissionTo(Permission::findOrCreate('create:product', 'tenant'));

            $base = [
                'product_code' => 'P-1', 'product_name' => 'Kabel', 'type' => 'product', 'brand' => 'UGREEN',
                'unit' => 'Pcs', 'categories' => 'Aksesoris|Kabel', 'has_sn' => 'false', 'warranty_value' => '',
                'warranty_unit' => '', 'variant_name' => '1M', 'sku' => 'SKU-1', 'purchase_price' => '100', 'sale_price' => '200',
            ];
            $columnMap = array_combine(array_keys($base), array_keys($base));

            $adminImport = Import::create([
                'file_name' => 'a.csv', 'file_path' => 'a.csv', 'importer' => ProductImporter::class,
                'total_rows' => 4, 'user_id' => $admin->id,
            ]);
            $importer = new ProductImporter($adminImport, $columnMap, ['tenant_key' => 'import-m', 'create_missing_masters' => true]);
            $importer($base);
            $importer(['brand' => 'ugreen', 'unit' => 'pcs', 'categories' => 'aksesoris|AKSESORIS', 'variant_name' => '2M', 'sku' => 'SKU-2'] + $base);

            $this->assertSame(['UGREEN'], Brand::forProduct()->pluck('name')->all());
            $this->assertSame(['Pcs'], Unit::pluck('name')->all());
            $this->assertSame(['Aksesoris', 'Kabel'], Category::forProduct()->orderBy('name')->pluck('name')->all());

            foreach (['TrashedBrand' => 'is deleted; restore it', 'Samsung' => 'exists with another type'] as $brand => $expected) {
                $thrown = null;
                try {
                    $importer(['product_code' => 'P-X', 'brand' => $brand, 'sku' => "SKU-{$brand}"] + $base);
                } catch (RowImportFailedException $e) {
                    $thrown = $e->getMessage();
                }
                $this->assertNotNull($thrown);
                $this->assertStringContainsString($expected, $thrown);
            }
            $this->assertSame(1, Brand::forProduct()->count());

            $staffImport = Import::create([
                'file_name' => 'b.csv', 'file_path' => 'b.csv', 'importer' => ProductImporter::class,
                'total_rows' => 1, 'user_id' => $staff->id,
            ]);
            $staffImporter = new ProductImporter($staffImport, $columnMap, ['tenant_key' => 'import-m', 'create_missing_masters' => true]);
            $denied = null;
            try {
                $staffImporter(['product_code' => 'P-2', 'brand' => 'Anker', 'sku' => 'SKU-3'] + $base);
            } catch (RowImportFailedException $e) {
                $denied = $e->getMessage();
            }
            $this->assertNotNull($denied);
            $this->assertStringContainsString('permission to create brand "Anker"', $denied);
            $this->assertFalse(Brand::where('name', 'Anker')->exists());
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            @unlink($file);
        }
    }

    public function test_xlsx_import_matches_csv_ignores_extra_sheets_downloads_xlsx_failures_and_validates_files(): void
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

        $header = [
            'product_code', 'product_name', 'type', 'brand', 'unit', 'categories',
            'has_sn', 'warranty_value', 'warranty_unit', 'variant_name', 'sku', 'purchase_price', 'sale_price',
        ];
        $logicalRows = [
            ['KBL-001', 'Kabel USB C', 'product', 'UGREEN', 'Pcs', 'Aksesoris|Kabel', false, 12, 'month', '1 Meter', 'KBL-001-1M', 15000, 25000],
            ['KBL-001', 'Kabel USB C', 'product', 'UGREEN', 'Pcs', 'Aksesoris|Kabel', false, 12, 'month', '2 Meter', 'KBL-001-2M', 20000, 35000],
            ['BAD-001', '=CMD()', 'product', 'UGREEN', 'Pcs', 'MissingCat', false, 12, 'month', '', 'BAD-SKU', 1000, 2000],
        ];

        $files = [];
        Storage::fake('import-test');
        try {
            foreach (['xlsx-csv', 'xlsx-book'] as $id) {
                $files[] = $file = tempnam(database_path(), 'xlsx-test-');
                DB::table('tenants')->insert([
                    'id' => $id, 'user_id' => 1, 'data' => json_encode(['tenancy_db_name' => basename($file)]),
                ]);
                DB::table('domains')->insert(['tenant_id' => $id, 'domain' => "{$id}.example.test"]);
                tenancy()->initialize($id);
                foreach ([
                    '0001_01_01_000000_create_users_table', '2025_11_24_003140_create_permission_tables',
                    '2025_12_10_043540_create_units_table', '2025_12_10_080126_create_brands_table',
                    '2025_12_10_091521_create_products_table', '2025_12_10_095632_create_categories_table',
                    '2025_12_10_125944_create_product_variants_table', '2026_09_03_122153_create_tenant_feature_limits_table',
                    '2026_09_03_122159_create_tenant_feature_toggles_table',
                    '2026_12_05_000001_create_imports_table', '2026_12_05_000002_create_failed_import_rows_table',
                    '2026_12_05_000003_create_notifications_table',
                ] as $migration) {
                    (require database_path("migrations/tenant/{$migration}.php"))->up();
                }
                DB::table('users')->insert(['name' => 'Importer', 'email' => 'import@example.test', 'password' => 'unused']);
                $user = User::firstOrFail();
                $user->givePermissionTo(Permission::findOrCreate('create:product', 'tenant'));
                $user->givePermissionTo(Permission::findOrCreate('update:product', 'tenant'));
                DB::table('brands')->insert(['name' => 'UGREEN', 'type' => 'product']);
                DB::table('units')->insert(['name' => 'Pcs']);
                DB::table('categories')->insert([
                    ['type' => 'product', 'name' => 'Aksesoris'],
                    ['type' => 'product', 'name' => 'Kabel'],
                ]);
                DB::table('tenant_feature_limits')->insert([
                    ['feature_code' => 'max_product', 'feature_type' => 'limit', 'max_value' => 10, 'synced_at' => now()],
                    ['feature_code' => 'data_import', 'feature_type' => 'boolean', 'max_value' => '1', 'synced_at' => now()],
                ]);

                Filament::setCurrentPanel(Filament::getPanel('tenant'));
                $this->actingAs($user, 'tenant');
                $page = new ListProducts;
                $page->cacheInteractsWithHeaderActions();
                $action = collect($page->getCachedHeaderActions())->first(fn ($action) => $action instanceof ImportAction);

                if ($id === 'xlsx-book') {
                    // Verify downloadable XLSX template
                    $exampleBytes = TestResponse::fromBaseResponse($action->getModalAction('downloadExampleXlsx')->call())->streamedContent();
                    $exampleRows = $this->readXlsxBytes($exampleBytes);
                    $this->assertSame($header, $exampleRows[0]);
                    $this->assertSame('KBL-001-1M', $exampleRows[1][10]);
                    $this->assertSame('KBL-001-2M', $exampleRows[2][10]);

                    // Verify file validation rejects corrupt, empty-data, and unsupported files
                    $rules = ['file' => array_map(
                        fn ($rule) => $rule instanceof \Closure ? $rule() : $rule,
                        $action->getFileValidationRules(),
                    )];
                    $corruptFile = $this->fakeTempUpload('corrupt.xlsx', 'not-a-zip');
                    $headerOnlyBytes = $this->buildXlsxBytes([$header]);
                    $headerOnlyFile = $this->fakeTempUpload('empty.xlsx', $headerOnlyBytes);
                    $txtFile = $this->fakeTempUpload('notes.txt', "a,b\n1,2\n");
                    try {
                        $this->assertTrue(Validator::make(['file' => $corruptFile], $rules)->fails());
                        $this->assertTrue(Validator::make(['file' => $headerOnlyFile], $rules)->fails());
                        $this->assertTrue(Validator::make(['file' => $txtFile], $rules)->fails());
                    } finally {
                        $corruptFile->delete();
                        $headerOnlyFile->delete();
                        $txtFile->delete();
                    }

                    // Build multi-sheet XLSX (sheet 2 must be ignored)
                    $xlsxBytes = $this->buildXlsxBytes(
                        [$header, ...$logicalRows],
                        [$header, ['SHEET2-IGNORED', 'Ignored', 'product', 'UGREEN', 'Pcs', 'Kabel', false, 12, 'month', '', 'IGN-1', 100, 200]],
                    );
                    $upload = $this->fakeTempUpload('catalog.xlsx', $xlsxBytes);
                    $this->assertFalse(Validator::make(['file' => $upload], $rules)->fails());
                } else {
                    $csv = Writer::fromString()->setDelimiter(';');
                    $csv->insertOne($header);
                    foreach ($logicalRows as $values) {
                        $csv->insertOne(array_map(fn ($v) => is_bool($v) ? ($v ? 'true' : 'false') : (string) $v, $values));
                    }
                    $upload = $this->fakeTempUpload('catalog.csv', $csv->toString());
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

            $snapshots = [];
            foreach (['xlsx-csv', 'xlsx-book'] as $id) {
                tenancy()->initialize($id);
                $product = Product::where('code', 'KBL-001')->sole();
                $import = Import::sole();
                $snapshots[$id] = [
                    'product_count' => Product::count(),
                    'name' => $product->name,
                    'brand' => $product->brand->name,
                    'unit' => $product->unit->name,
                    'has_sn' => (bool) $product->has_sn,
                    'warranty' => [$product->warranty_value, $product->warranty_unit],
                    'categories' => $product->categories()->orderBy('name')->pluck('name')->all(),
                    'variants' => $product->variants()->orderBy('sku')->get(['name', 'sku', 'purchase_price', 'sale_price'])->toArray(),
                    'successful_rows' => $import->successful_rows,
                    'failed_rows' => $import->failedRows()->count(),
                ];

                if ($id === 'xlsx-book') {
                    $this->assertNull(Product::where('code', 'SHEET2-IGNORED')->first());
                    $notice = json_decode(DB::table('notifications')->sole()->data, true, flags: JSON_THROW_ON_ERROR);
                    $url = 'http://xlsx-book.example.test'.$notice['actions'][0]['url'];
                    $this->actingAs(User::firstOrFail(), 'tenant');
                    $response = $this->get($url)->assertOk();
                    $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('Content-Type'));
                    $failedRows = $this->readXlsxBytes($response->streamedContent());
                    $this->assertSame([...$header, __('filament-actions::import.failure_csv.error_header')], $failedRows[0]);
                    $this->assertSame("'=CMD()", $failedRows[1][1]);
                    $this->assertStringContainsString('MissingCat', $failedRows[1][count($header)]);
                }
                tenancy()->end();
            }

            $this->assertSame($snapshots['xlsx-csv'], $snapshots['xlsx-book']);
            $this->assertSame(1, $snapshots['xlsx-book']['product_count']);
            $this->assertSame(2, $snapshots['xlsx-book']['successful_rows']);
            $this->assertSame(1, $snapshots['xlsx-book']['failed_rows']);
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    private function fakeTempUpload(string $originalName, string $contents): TemporaryUploadedFile
    {
        $ext = pathinfo($originalName, PATHINFO_EXTENSION);
        $filename = 'test-meta'.base64_encode($originalName).'-.'.$ext;
        Storage::disk('import-test')->put(FileUploadConfiguration::path($filename, false), $contents);

        return new TemporaryUploadedFile($filename, 'import-test');
    }

    public function test_retail_mode_rejects_service_rows_and_upsert_locks_type_and_has_sn_after_inventory_history(): void
    {
        $this->app->setLocale('en');
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        require_once database_path('migrations/2019_09_15_000010_create_tenants_table.php');
        (new \CreateTenantsTable)->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);

        $baseRow = [
            'product_code' => 'P-1', 'product_name' => 'Item 1', 'type' => 'product', 'brand' => '', 'unit' => '',
            'categories' => '', 'has_sn' => 'false', 'warranty_value' => '', 'warranty_unit' => '',
            'variant_name' => '', 'sku' => 'SKU-1', 'purchase_price' => '100', 'sale_price' => '200',
        ];
        $columnMap = array_combine(array_keys($baseRow), array_keys($baseRow));

        $files = [];
        try {
            // 1. Tenant mode retail menolak baris bertipe service, sementara product lolos.
            $files[] = $retailFile = tempnam(database_path(), 'import-retail-');
            DB::table('tenants')->insert([
                'id' => 'import-rtl', 'user_id' => 1, 'store_mode' => 'retail',
                'data' => json_encode(['tenancy_db_name' => basename($retailFile)]),
            ]);
            tenancy()->initialize('import-rtl');
            foreach ([
                '0001_01_01_000000_create_users_table', '2025_11_24_003140_create_permission_tables',
                '2025_12_10_043540_create_units_table', '2025_12_10_080126_create_brands_table',
                '2025_12_10_091521_create_products_table', '2025_12_10_095632_create_categories_table',
                '2025_12_10_125944_create_product_variants_table', '2026_09_03_122153_create_tenant_feature_limits_table',
                '2026_09_03_122159_create_tenant_feature_toggles_table',
                '2026_12_05_000001_create_imports_table', '2026_12_05_000002_create_failed_import_rows_table',
            ] as $migration) {
                (require database_path("migrations/tenant/{$migration}.php"))->up();
            }
            DB::table('tenant_feature_limits')->insert([
                ['feature_code' => 'max_product', 'feature_type' => 'limit', 'max_value' => 10, 'synced_at' => now()],
                ['feature_code' => 'data_import', 'feature_type' => 'boolean', 'max_value' => '1', 'synced_at' => now()],
            ]);
            DB::table('users')->insert(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'unused']);
            $retailAdmin = User::firstOrFail();
            $retailAdmin->givePermissionTo([
                Permission::findOrCreate('create:product', 'tenant'),
                Permission::findOrCreate('update:product', 'tenant'),
            ]);
            $retailImport = Import::create([
                'file_name' => 'retail.csv', 'file_path' => 'retail.csv',
                'importer' => ProductImporter::class, 'total_rows' => 2, 'user_id' => $retailAdmin->id,
            ]);
            $retailImporter = new ProductImporter($retailImport, $columnMap, ['tenant_key' => 'import-rtl']);

            $serviceRejected = null;
            try {
                $retailImporter(['product_code' => 'SVC-1', 'type' => 'service', 'sku' => 'SKU-SVC'] + $baseRow);
            } catch (RowImportFailedException $e) {
                $serviceRejected = $e->getMessage();
            }
            $this->assertSame('Service items are not allowed in Retail Store mode.', $serviceRejected);
            $this->assertFalse(Product::where('code', 'SVC-1')->exists());

            $retailImporter($baseRow);
            $this->assertTrue(Product::where('code', 'P-1')->exists());
            tenancy()->end();

            // 2. Produk yang sudah punya riwayat stok/serial mengunci perubahan type & has_sn saat upsert,
            // tetapi tetap mengizinkan update metadata/harga & produk tanpa riwayat masih boleh ubah has_sn.
            $files[] = $svcFile = tempnam(database_path(), 'import-lock-');
            DB::table('tenants')->insert([
                'id' => 'import-lck', 'user_id' => 1, 'store_mode' => 'service',
                'data' => json_encode(['tenancy_db_name' => basename($svcFile)]),
            ]);
            tenancy()->initialize('import-lck');
            foreach ([
                '0001_01_01_000000_create_users_table', '2025_11_24_003140_create_permission_tables',
                '2025_12_03_015708_create_branches_table', '2025_12_10_043540_create_units_table',
                '2025_12_10_080126_create_brands_table', '2025_12_10_091521_create_products_table',
                '2025_12_10_095632_create_categories_table', '2025_12_10_125944_create_product_variants_table',
                '2025_12_11_072644_create_stocks_table', '2025_12_11_082515_create_product_serials_table',
                '2025_12_11_091602_create_stock_movements_table', '2025_12_11_151157_create_stock_opnames_table',
                '2025_12_11_151218_create_stock_opname_items_table', '2026_09_03_122153_create_tenant_feature_limits_table',
                '2026_09_03_122159_create_tenant_feature_toggles_table',
                '2026_12_05_000001_create_imports_table', '2026_12_05_000002_create_failed_import_rows_table',
            ] as $migration) {
                (require database_path("migrations/tenant/{$migration}.php"))->up();
            }
            DB::table('tenant_feature_limits')->insert([
                ['feature_code' => 'max_product', 'feature_type' => 'limit', 'max_value' => 10, 'synced_at' => now()],
                ['feature_code' => 'data_import', 'feature_type' => 'boolean', 'max_value' => '1', 'synced_at' => now()],
            ]);
            DB::table('users')->insert(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'unused']);
            $svcAdmin = User::firstOrFail();
            $svcAdmin->givePermissionTo([
                Permission::findOrCreate('create:product', 'tenant'),
                Permission::findOrCreate('update:product', 'tenant'),
            ]);
            $branchId = DB::table('branches')->insertGetId([
                'name' => 'Main', 'code' => 'MAIN', 'phone' => '0811', 'address' => 'HQ', 'is_active' => 1,
            ]);

            $svcImport = Import::create([
                'file_name' => 'lock.csv', 'file_path' => 'lock.csv',
                'importer' => ProductImporter::class, 'total_rows' => 5, 'user_id' => $svcAdmin->id,
            ]);
            $svcImporter = new ProductImporter($svcImport, $columnMap, ['tenant_key' => 'import-lck']);

            // Buat 2 produk awal: P-TRACK (has_sn=true) & P-FRESH (has_sn=false)
            $svcImporter(['product_code' => 'P-TRACK', 'product_name' => 'Phone', 'has_sn' => 'true', 'sku' => 'SKU-TRACK'] + $baseRow);
            $svcImporter(['product_code' => 'P-FRESH', 'product_name' => 'Adapter', 'has_sn' => 'false', 'sku' => 'SKU-FRESH'] + $baseRow);

            $tracked = Product::where('code', 'P-TRACK')->sole();
            $trackedVariant = $tracked->variants()->sole();
            DB::table('stocks')->insert([
                'branch_id' => $branchId, 'product_id' => $tracked->id, 'product_variant_id' => $trackedVariant->id, 'stock' => 2,
            ]);

            // Update nama & harga pada P-TRACK tanpa mengubah type/has_sn -> lolos.
            $svcImporter(['product_code' => 'P-TRACK', 'product_name' => 'Phone v2', 'has_sn' => 'true', 'sku' => 'SKU-TRACK', 'sale_price' => '350'] + $baseRow);
            $this->assertSame('Phone v2', $tracked->fresh()->name);
            $this->assertEquals(350, $trackedVariant->fresh()->sale_price);

            // Upaya mengganti has_sn atau type pada P-TRACK -> wajib ditolak.
            foreach ([
                ['product_code' => 'P-TRACK', 'has_sn' => 'false', 'sku' => 'SKU-TRACK'] + $baseRow,
                ['product_code' => 'P-TRACK', 'type' => 'service', 'has_sn' => 'false', 'sku' => 'SKU-TRACK'] + $baseRow,
            ] as $mutatingRow) {
                $blocked = null;
                try {
                    $svcImporter($mutatingRow);
                } catch (RowImportFailedException $e) {
                    $blocked = $e->getMessage();
                }
                $this->assertSame('Cannot change product type or serial tracking after stock, movements, or serial numbers exist.', $blocked);
            }
            $this->assertSame('product', $tracked->fresh()->type);
            $this->assertTrue((bool) $tracked->fresh()->has_sn);

            // P-FRESH (belum punya riwayat stok/serial) masih boleh mengubah has_sn dari false -> true.
            $svcImporter(['product_code' => 'P-FRESH', 'has_sn' => 'true', 'sku' => 'SKU-FRESH'] + $baseRow);
            $this->assertTrue((bool) Product::where('code', 'P-FRESH')->sole()->has_sn);

            tenancy()->end();
        } finally {
            tenancy()->end();
            Tenant::flushFeatureCache();
            foreach ($files as $file) {
                @unlink($file);
            }
        }
    }

    /**
     * @param  list<list<mixed>>  $sheet1Rows
     * @param  ?list<list<mixed>>  $sheet2Rows
     */
    private function buildXlsxBytes(array $sheet1Rows, ?array $sheet2Rows = null): string
    {
        $path = tempnam(sys_get_temp_dir(), 'test-xlsx-');
        try {
            $writer = new XlsxWriter;
            $writer->openToFile($path);
            foreach ($sheet1Rows as $row) {
                $writer->addRow(Row::fromValues($row));
            }
            if ($sheet2Rows !== null) {
                $writer->addNewSheetAndMakeItCurrent();
                foreach ($sheet2Rows as $row) {
                    $writer->addRow(Row::fromValues($row));
                }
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
        $path = tempnam(sys_get_temp_dir(), 'read-xlsx-');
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
