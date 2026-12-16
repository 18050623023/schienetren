<?php

namespace Tests\Unit;

use App\Filament\Tenant\Resources\Products\Pages\CreateProduct;
use App\Filament\Tenant\Resources\Products\Pages\EditProduct;
use App\Filament\Tenant\Resources\Products\Schemas\ProductForm;
use App\Models\Tenant\Product;
use App\Services\DatabaseService;
use DomainException;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Tests\TestCase;

class ProductCatalogLifecycleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind(DatabaseService::class, fn () => new class extends DatabaseService
        {
            public function getEnumValues(string $table, string $column): array
            {
                return [];
            }
        });
    }

    public function test_product_form_starts_with_a_default_variant_and_uses_the_relationship_lifecycle(): void
    {
        $livewire = new class extends Component implements HasSchemas
        {
            use InteractsWithSchemas;

            public array $data = [];
        };

        $schema = ProductForm::configure(Schema::make($livewire)->model(new Product)->statePath('data'));
        $schema->fill();

        /** @var Repeater $variants */
        $variants = $schema->getFlatComponents(withHidden: true)['variants'];

        $this->assertInstanceOf(Repeater::class, $variants);
        $this->assertSame('variants', $variants->getRelationshipName());
        $this->assertCount(1, $livewire->data['variants']);
        $this->assertSame(CreateRecord::class, (new \ReflectionMethod(CreateProduct::class, 'handleRecordCreation'))->getDeclaringClass()->getName());
        $this->assertSame(EditRecord::class, (new \ReflectionMethod(EditProduct::class, 'handleRecordUpdate'))->getDeclaringClass()->getName());
    }

    public function test_unique_constraints_reject_duplicate_product_code_and_variant_sku_including_soft_deleted(): void
    {
        foreach ([
            '2025_12_03_015708_create_branches_table',
            '2025_12_10_043540_create_units_table',
            '2025_12_10_080126_create_brands_table',
            '2025_12_10_091521_create_products_table',
            '2025_12_10_125944_create_product_variants_table',
        ] as $migration) {
            (require database_path("migrations/tenant/{$migration}.php"))->up();
        }

        DB::table('branches')->insert([
            'name' => 'Main', 'code' => 'MAIN', 'phone' => '0812', 'address' => 'HQ', 'deleted_at' => now(),
        ]);
        $branchRejected = false;
        try {
            DB::table('branches')->insert(['name' => 'Dup', 'code' => 'MAIN', 'phone' => '0813', 'address' => 'HQ2']);
        } catch (QueryException) {
            $branchRejected = true;
        }
        $this->assertTrue($branchRejected, 'Expected branches.code unique index to reject soft-deleted duplicate.');

        $productId = DB::table('products')->insertGetId([
            'code' => 'PRD-001', 'name' => 'Cable', 'type' => 'product', 'deleted_at' => now(),
        ]);
        DB::table('product_variants')->insert([
            'product_id' => $productId, 'name' => null, 'sku' => 'SKU-001',
            'purchase_price' => 1000, 'sale_price' => 2000, 'deleted_at' => now(),
        ]);

        $codeRejected = false;
        try {
            DB::table('products')->insert(['code' => 'PRD-001', 'name' => 'Duplicate', 'type' => 'product']);
        } catch (QueryException) {
            $codeRejected = true;
        }
        $this->assertTrue($codeRejected, 'Expected products.code unique index to reject soft-deleted duplicate.');

        $secondProductId = DB::table('products')->insertGetId([
            'code' => 'PRD-002', 'name' => 'Adapter', 'type' => 'product',
        ]);

        $skuRejected = false;
        try {
            DB::table('product_variants')->insert([
                'product_id' => $secondProductId, 'name' => null, 'sku' => 'SKU-001',
                'purchase_price' => 1000, 'sale_price' => 2000,
            ]);
        } catch (QueryException) {
            $skuRejected = true;
        }
        $this->assertTrue($skuRejected, 'Expected product_variants.sku unique index to reject soft-deleted duplicate.');
    }

    public function test_audit_duplicates_command_reports_duplicates_and_validates_schema(): void
    {
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        require_once database_path('migrations/2019_09_15_000010_create_tenants_table.php');
        (new \CreateTenantsTable)->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);

        $file = tempnam(database_path(), 'audit-test-');
        try {
            DB::table('tenants')->insert([
                'id' => 'audit-a', 'user_id' => 1,
                'data' => json_encode(['tenancy_db_name' => basename($file)]),
            ]);
            tenancy()->initialize('audit-a');
            foreach ([
                '2025_12_10_043540_create_units_table',
                '2025_12_10_080126_create_brands_table',
                '2025_12_10_091521_create_products_table',
            ] as $migration) {
                (require database_path("migrations/tenant/{$migration}.php"))->up();
            }
            DB::table('products')->insert([
                ['code' => 'DUP-1', 'name' => 'Shared Name', 'type' => 'product', 'deleted_at' => null],
                ['code' => 'DUP-2', 'name' => 'Shared Name', 'type' => 'product', 'deleted_at' => now()],
            ]);
            tenancy()->end();

            $this->assertSame(1, Artisan::call('tenants:audit-duplicates', ['table' => 'products', 'columns' => ['name']]));
            $output = Artisan::output();
            $this->assertStringContainsString('Shared Name', $output);
            $this->assertStringContainsString('1 active, 1 soft-deleted', $output);

            $this->assertSame(1, Artisan::call('tenants:audit-duplicates', ['table' => 'nonexistent_table', 'columns' => ['code']]));

            tenancy()->initialize('audit-a');
            DB::table('products')->whereNotNull('deleted_at')->update(['name' => 'Shared Name Old']);
            tenancy()->end();

            $this->assertSame(0, Artisan::call('tenants:audit-duplicates', ['table' => 'products', 'columns' => ['name']]));
        } finally {
            tenancy()->end();
            @unlink($file);
        }
    }

    public function test_product_locks_type_and_has_sn_after_inventory_history_and_fixes_serials_relation(): void
    {
        $this->app->setLocale('en');
        foreach ([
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
        ] as $migration) {
            (require database_path("migrations/tenant/{$migration}.php"))->up();
        }

        $branchId = DB::table('branches')->insertGetId([
            'name' => 'Main', 'code' => 'MAIN', 'phone' => '0811', 'address' => 'HQ', 'is_active' => 1,
        ]);
        $product = Product::withoutEvents(fn (): Product => Product::create([
            'code' => 'PRD-LCK', 'name' => 'Phone', 'type' => 'product', 'has_sn' => false,
        ]));
        $variantId = DB::table('product_variants')->insertGetId([
            'product_id' => $product->id, 'name' => null, 'sku' => 'SKU-LCK', 'purchase_price' => 100, 'sale_price' => 200,
        ]);

        // Belum ada riwayat stok/mutasi/opname/serial -> boleh ganti has_sn dan field form tidak terkunci.
        $this->assertFalse($product->hasInventoryTrackingHistory());
        $product->update(['has_sn' => true]);
        $this->assertTrue((bool) $product->fresh()->has_sn);

        $livewire = new class extends Component implements HasSchemas
        {
            use InteractsWithSchemas;

            public array $data = [];
        };
        $unlockedSchema = ProductForm::configure(Schema::make($livewire)->model($product)->statePath('data'));
        /** @var Select $typeFieldUnlocked */
        $typeFieldUnlocked = $unlockedSchema->getFlatComponents(withHidden: true)['type'];
        /** @var Radio $hasSnFieldUnlocked */
        $hasSnFieldUnlocked = $unlockedSchema->getFlatComponents(withHidden: true)['has_sn'];
        $this->assertFalse($typeFieldUnlocked->isDisabled());
        $this->assertFalse($hasSnFieldUnlocked->isDisabled());

        // Tambah 1 serial -> relasi serials() via hasManyThrough aktif & hasInventoryTrackingHistory() menjadi true.
        DB::table('product_serials')->insert([
            'branch_id' => $branchId, 'product_variant_id' => $variantId, 'serial_number' => 'SN-LCK-1', 'status' => 'available',
        ]);
        $this->assertSame(1, $product->serials()->count());
        $this->assertTrue($product->hasInventoryTrackingHistory());

        $lockedSchema = ProductForm::configure(Schema::make($livewire)->model($product)->statePath('data'));
        /** @var Select $typeFieldLocked */
        $typeFieldLocked = $lockedSchema->getFlatComponents(withHidden: true)['type'];
        /** @var Radio $hasSnFieldLocked */
        $hasSnFieldLocked = $lockedSchema->getFlatComponents(withHidden: true)['has_sn'];
        $this->assertTrue($typeFieldLocked->isDisabled());
        $this->assertTrue($hasSnFieldLocked->isDisabled());

        // Ubah nama tetap boleh, namun ubah has_sn atau type wajib ditolak oleh Product::updating().
        $product->update(['name' => 'Phone Pro']);
        $this->assertSame('Phone Pro', $product->fresh()->name);

        foreach ([['has_sn' => false], ['type' => 'service']] as $payload) {
            $blocked = false;
            try {
                $product->fresh()->update($payload);
            } catch (DomainException $e) {
                $blocked = str_contains($e->getMessage(), 'Cannot change product type or serial tracking');
            }
            $this->assertTrue($blocked, 'Expected Product::updating() to block mutating type/has_sn after serial history exists.');
        }
    }
}
