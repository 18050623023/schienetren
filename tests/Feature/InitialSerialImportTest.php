<?php

namespace Tests\Feature;

use App\Filament\Tenant\Imports\InitialSerialImporter;
use App\Filament\Tenant\Imports\InitialStockImporter;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions\ActionStatus;
use App\Filament\Tenant\Resources\StockOpnames\Pages\CreateStockOpname;
use App\Filament\Tenant\Resources\StockOpnames\Pages\ViewInitialStock;
use App\Filament\Tenant\Resources\Stocks\Pages\ListStocks;
use App\Models\Tenant;
use App\Models\Tenant\Import;
use App\Models\Tenant\Permission;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockMovement;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\StockOpnameItem;
use App\Models\Tenant\StockOpnameItemSerial;
use App\Models\Tenant\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\ImportAction;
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
use Tests\TestCase;

class InitialSerialImportTest extends TestCase
{
    public function test_initial_serial_import_merges_with_non_sn_draft_enforces_tenant_uniqueness_and_posts_together(): void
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

        $header = ['branch_code', 'sku', 'serial_number', 'note'];
        $rows = [
            ['MAIN', 'IPH-15-BLK', 'SN-001', 'Unit 1'],
            ['MAIN', 'IPH-15-BLK', 'SN-002', 'Unit 2'],
            ['MAIN', 'IPH-15-BLK', 'SN-001', 'Duplicate in same file/draft'],
            ['MAIN', 'IPH-15-BLU', 'SN-002', 'Duplicate across SKU in same draft'],
            ['MAIN', 'IPH-15-BLK', 'SN-OTHER-BR', 'Available in branch B'],
            ['MAIN', 'IPH-15-BLK', 'SN-SOLD', 'Historical sold SN'],
            ['MAIN', 'IPH-15-BLK', 'SN-OTHER-VAR', 'Belongs to another variant'],
            ['MAIN', 'SKU-NON-SN', 'SN-999', 'Non-SN product must fail'],
            ['MAIN', 'SKU-SVC', 'SN-998', 'Service must fail'],
        ];

        $files = [];
        Storage::fake('import-test');
        try {
            foreach (['sn-csv', 'sn-xlsx'] as $id) {
                $files[] = $file = tempnam(database_path(), 'sn-import-');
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

                // Pre-existing serials in another branch / historical / another variant
                DB::table('product_serials')->insert([
                    ['branch_id' => $otherBranchId, 'product_variant_id' => $vBlk, 'serial_number' => 'SN-OTHER-BR', 'status' => 'available'],
                    ['branch_id' => $otherBranchId, 'product_variant_id' => $vBlk, 'serial_number' => 'SN-SOLD', 'status' => 'sold'],
                    ['branch_id' => $otherBranchId, 'product_variant_id' => $vBlu, 'serial_number' => 'SN-OTHER-VAR', 'status' => 'available'],
                ]);

                Filament::setCurrentPanel(Filament::getPanel('tenant'));
                $this->actingAs($user, 'tenant');

                // Langkah 1: import 1 barang Non-SN dulu (Tahap 2) agar membentuk 1 Draft StockOpname untuk MAIN
                $nonSnImport = Import::create([
                    'file_name' => 'non-sn.csv', 'file_path' => 'non-sn.csv',
                    'importer' => InitialStockImporter::class, 'total_rows' => 1, 'user_id' => $user->id,
                ]);
                (new InitialStockImporter(
                    $nonSnImport,
                    ['branch_code' => 'branch_code', 'sku' => 'sku', 'quantity' => 'quantity', 'note' => 'note'],
                    ['tenant_key' => $id, 'locked_branch_id' => $mainId],
                ))(['branch_code' => '', 'sku' => 'SKU-NON-SN', 'quantity' => '10', 'note' => 'Non-SN batch']);

                $draft = StockOpname::sole();

                // Langkah 2: buka ViewInitialStock untuk draft tersebut dan ambil aksi Import Serial Numbers (SN) dari dropdown
                $viewPage = new ViewInitialStock;
                $viewPage->record = $draft;
                $viewPage->cacheInteractsWithHeaderActions();
                $serialAction = $this->findHeaderImportAction($viewPage->getCachedHeaderActions(), 'importInitialSerials');
                $this->assertNotNull($serialAction);
                $this->assertSame($mainId, $serialAction->getLockedBranchId());

                if ($id === 'sn-xlsx') {
                    $exampleXlsx = TestResponse::fromBaseResponse($serialAction->getModalAction('downloadExampleXlsx')->call())->streamedContent();
                    $this->assertSame($header, $this->readXlsxBytes($exampleXlsx)[0]);
                    $upload = $this->fakeTempUpload('initial-serials.xlsx', $this->buildXlsxBytes([$header, ...$rows]));
                } else {
                    $csv = CsvWriter::fromString()->setDelimiter(';');
                    $csv->insertOne($header);
                    foreach ($rows as $row) {
                        $csv->insertOne($row);
                    }
                    $upload = $this->fakeTempUpload('initial-serials.csv', $csv->toString());
                }

                try {
                    $serialAction->data(['file' => $upload, 'columnMap' => array_combine($header, $header)])->call();
                } finally {
                    $upload->delete();
                }

                Auth::forgetGuards();
                tenancy()->end();
            }

            Artisan::call('queue:work', ['connection' => 'database', '--stop-when-empty' => true, '--sleep' => 0, '--tries' => 1]);
            $this->assertSame(0, DB::table('failed_jobs')->count(), Artisan::output());

            foreach (['sn-csv', 'sn-xlsx'] as $id) {
                tenancy()->initialize($id);

                // Tetap tepat 1 Draft StockOpname yang menampung item Non-SN (qty 10) + item SN (qty 2, 2 serial).
                $draft = StockOpname::sole();
                $this->assertSame('draft', $draft->status);
                $this->assertSame(0, Stock::count());

                $this->assertSame(2, $draft->items()->count());
                $snItem = StockOpnameItem::whereHas('productVariant', fn ($q) => $q->where('sku', 'IPH-15-BLK'))->sole();
                $this->assertSame(2, (int) $snItem->actual_qty);
                $this->assertSame(2, (int) $snItem->difference);
                $this->assertSame(['SN-001', 'SN-002'], $snItem->serials()->orderBy('serial_number')->pluck('serial_number')->all());
                $this->assertSame(['Unit 1', 'Unit 2'], $snItem->serials()->orderBy('serial_number')->pluck('note')->all());

                $serialImport = Import::where('importer', InitialSerialImporter::class)->sole();
                $this->assertSame(2, $serialImport->successful_rows);
                $this->assertSame(9, $serialImport->processed_rows);
                $this->assertSame(7, $serialImport->failedRows()->count());

                $errors = $serialImport->failedRows()->pluck('validation_error')->implode(' ');
                $this->assertStringContainsString('already listed in Initial Stock draft', $errors);
                $this->assertStringContainsString('currently available in branch "Other Branch"', $errors);
                $this->assertStringContainsString('historical status "sold"', $errors);
                $this->assertStringContainsString('registered to another product variant', $errors);
                $this->assertStringContainsString('Initial Stock (Non-SN) Import', $errors);
                $this->assertStringContainsString('do not track stock', $errors);

                // Verifikasi unduhan baris gagal mengikuti format upload
                $notice = json_decode(DB::table('notifications')->sole()->data, true, flags: JSON_THROW_ON_ERROR);
                $this->assertSame('warning', $notice['status'] ?? null);
                $this->assertStringContainsString('Saved to Initial Stock draft.', $notice['body']);

                $this->flushSession();
                $url = "http://{$id}.example.test".$notice['actions'][0]['url'];
                $this->actingAs(User::firstOrFail(), 'tenant');
                $response = $this->get($url)->assertOk();
                if ($id === 'sn-xlsx') {
                    $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('Content-Type'));
                    $this->assertCount(8, $this->readXlsxBytes($response->streamedContent())); // header + 7 failed rows
                } else {
                    $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
                    $this->assertStringContainsString('branch_code;sku;serial_number;note;', $response->streamedContent());
                }

                // Request HTTP di atas menutup konteks tenant lewat terminating hook; buka kembali sebelum post draft.
                tenancy()->initialize($id);

                // Post Initial Stock -> 1 klik mengesahkan Non-SN (10) & SN (2) sekaligus + pivot stock_movement_serials
                Filament::setCurrentPanel(Filament::getPanel('tenant'));
                ActionStatus::initialStockPost($draft);
                $draft->refresh();
                $this->assertSame('posted', $draft->status);
                $this->assertSame(12, (int) Stock::sum('stock'));
                $this->assertSame(
                    ['SN-001', 'SN-002'],
                    ProductSerial::where('branch_id', $draft->branch_id)->orderBy('serial_number')->pluck('serial_number')->all()
                );

                $snMovement = StockMovement::where('source_type', StockOpname::class)
                    ->where('source_id', $draft->id)
                    ->where('product_variant_id', $snItem->product_variant_id)
                    ->sole();
                $this->assertSame(2, $snMovement->quantity);
                $this->assertSame(2, $snMovement->productSerials()->count());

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

    public function test_post_initial_item_two_layer_guard_blocks_conflicting_serials(): void
    {
        $this->app->setLocale('en');
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        require_once database_path('migrations/2019_09_15_000010_create_tenants_table.php');
        (new \CreateTenantsTable)->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);

        $file = tempnam(database_path(), 'sn-post-guard-');
        try {
            DB::table('tenants')->insert([
                'id' => 'sn-guard', 'user_id' => 1, 'data' => json_encode(['tenancy_db_name' => basename($file)]),
            ]);
            tenancy()->initialize('sn-guard');
            foreach ([
                '0001_01_01_000000_create_users_table', '2025_11_24_003140_create_permission_tables',
                '2025_12_03_015708_create_branches_table', '2025_12_10_043540_create_units_table',
                '2025_12_10_080126_create_brands_table', '2025_12_10_091521_create_products_table',
                '2025_12_10_125944_create_product_variants_table', '2025_12_11_072644_create_stocks_table',
                '2025_12_11_082515_create_product_serials_table', '2025_12_11_091602_create_stock_movements_table',
                '2025_12_11_151157_create_stock_opnames_table', '2025_12_11_151218_create_stock_opname_items_table',
                '2025_12_11_151230_create_stock_opname_item_serials_table', '2026_08_24_142424_create_settings_table',
                '2026_09_03_122153_create_tenant_feature_limits_table', '2026_09_03_122159_create_tenant_feature_toggles_table',
            ] as $migration) {
                (require database_path("migrations/tenant/{$migration}.php"))->up();
            }

            DB::table('users')->insert(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'unused']);
            $user = User::firstOrFail();
            Filament::setCurrentPanel(Filament::getPanel('tenant'));
            $this->actingAs($user, 'tenant');

            $br1 = DB::table('branches')->insertGetId(['name' => 'Br 1', 'code' => 'BR1', 'phone' => '081', 'address' => 'A', 'is_active' => 1]);
            $br2 = DB::table('branches')->insertGetId(['name' => 'Br 2', 'code' => 'BR2', 'phone' => '082', 'address' => 'B', 'is_active' => 1]);
            $prod = DB::table('products')->insertGetId(['code' => 'P-SN', 'name' => 'Phone', 'type' => 'product', 'has_sn' => 1]);
            $v1 = DB::table('product_variants')->insertGetId(['product_id' => $prod, 'name' => 'V1', 'sku' => 'SKU-V1', 'purchase_price' => 100, 'sale_price' => 200]);

            $draft = StockOpname::create([
                'branch_id' => $br1, 'reference' => 'SO-TEST-0001', 'date' => now(),
                'type' => 'initial', 'status' => 'draft', 'created_by' => $user->id,
            ]);
            $item = StockOpnameItem::create([
                'stock_opname_id' => $draft->id, 'branch_id' => $br1,
                'product_id' => $prod, 'product_variant_id' => $v1, 'actual_qty' => 1,
            ]);
            StockOpnameItemSerial::create([
                'stock_opname_item_id' => $item->id, 'product_id' => $prod,
                'product_variant_id' => $v1, 'serial_number' => 'SN-RACE', 'status' => 'EXTRA',
            ]);

            // Simulasi: setelah draft dibuat, SN-RACE ternyata sudah tersedia di cabang lain sebelum klik Post.
            DB::table('product_serials')->insert([
                'branch_id' => $br2, 'product_variant_id' => $v1, 'serial_number' => 'SN-RACE', 'status' => 'available',
            ]);

            $halted = false;
            try {
                ActionStatus::initialStockPost($draft);
            } catch (Halt) {
                $halted = true;
            }
            $this->assertTrue($halted);
            $this->assertSame('draft', $draft->fresh()->status);
            $this->assertSame(0, Stock::count());

            // Simulasi ke-2: SN berubah status menjadi 'sold' -> juga harus ditolak saat Post.
            DB::table('product_serials')->where('serial_number', 'SN-RACE')->update(['status' => 'sold']);
            $haltedSold = false;
            try {
                ActionStatus::initialStockPost($draft);
            } catch (Halt) {
                $haltedSold = true;
            }
            $this->assertTrue($haltedSold);
            $this->assertSame('draft', $draft->fresh()->status);
            $this->assertSame(0, Stock::count());

            // Simulasi ke-3: Produk has_sn = true dengan 0 SN atau jumlah SN < actual_qty -> wajib ditolak saat Post.
            $item->serials()->delete();
            $item->update(['actual_qty' => 2]);
            $haltedEmptySn = false;
            try {
                ActionStatus::initialStockPost($draft->fresh());
            } catch (Halt) {
                $haltedEmptySn = true;
            }
            $this->assertTrue($haltedEmptySn, 'Serialized item with 0 serials must halt on Post Initial Stock.');
            $this->assertSame('draft', $draft->fresh()->status);
            $this->assertSame(0, Stock::count());

            // Simulasi ke-4: CreateStockOpname manual menolak produk has_sn jika SN kosong / kurang / duplikat.
            $createPage = new CreateStockOpname;
            $handleCreate = new \ReflectionMethod(CreateStockOpname::class, 'handleRecordCreation');
            $handleCreate->setAccessible(true);

            foreach ([[], [['serial_number' => '   ']], [['serial_number' => 'SN-DUP'], ['serial_number' => 'SN-DUP']]] as $badSerials) {
                $haltedManual = false;
                try {
                    $handleCreate->invoke($createPage, [
                        'branch_id' => $br2,
                        'date' => now()->toDateString(),
                        'items' => [[
                            'product_id' => $prod,
                            'product_variant_id' => $v1,
                            'qty' => 2,
                            'serials' => $badSerials,
                        ]],
                    ]);
                } catch (Halt) {
                    $haltedManual = true;
                }
                $this->assertTrue($haltedManual, 'CreateStockOpname must reject serialized item with empty, missing, or duplicate SNs.');
            }
            $this->assertSame(0, StockOpname::where('branch_id', $br2)->count());

            // Input valid di CreateStockOpname (jumlah SN trimmed == qty, unik) harus lolos.
            $createdDraft = $handleCreate->invoke($createPage, [
                'branch_id' => $br2,
                'date' => now()->toDateString(),
                'items' => [[
                    'product_id' => $prod,
                    'product_variant_id' => $v1,
                    'qty' => 2,
                    'serials' => [['serial_number' => ' SN-MANUAL-1 '], ['serial_number' => 'SN-MANUAL-2']],
                ]],
            ]);
            $this->assertSame(['SN-MANUAL-1', 'SN-MANUAL-2'], $createdDraft->items()->sole()->serials()->orderBy('serial_number')->pluck('serial_number')->all());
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
        $path = tempnam(sys_get_temp_dir(), 'sn-xlsx-');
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
        $path = tempnam(sys_get_temp_dir(), 'read-sn-xlsx-');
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
