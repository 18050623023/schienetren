<?php

namespace Tests\Unit;

use App\Filament\Admin\Resources\Roles\RoleResource as AdminRoleResource;
use App\Filament\Tenant\Resources\DeviceModels\DeviceModelResource;
use App\Filament\Tenant\Resources\Employees\EmployeesResource;
use App\Filament\Tenant\Resources\FinanceAccountCategories\FinanceAccountCategoryResource;
use App\Filament\Tenant\Resources\Products\ProductResource;
use App\Filament\Tenant\Resources\Roles\RoleResource as TenantRoleResource;
use App\Filament\Tenant\Resources\WorkShifts\WorkShiftResource;
use App\Models\Role as CentralRole;
use App\Models\Tenant\Product;
use App\Models\Tenant\Role as TenantRole;
use App\Models\Tenant\WorkShift;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Tests\TestCase;

class ResourceSoftDeletesTest extends TestCase
{
    private function makeTableHost(): HasTable
    {
        return new class extends Component implements HasForms, HasTable
        {
            use InteractsWithForms;
            use InteractsWithTable;
        };
    }

    /**
     * @param  array<int, object>  $actions
     * @return array<int, class-string>
     */
    private function flattenActionClasses(array $actions): array
    {
        $classes = [];
        foreach ($actions as $action) {
            if ($action instanceof ActionGroup) {
                $classes = array_merge($classes, $this->flattenActionClasses($action->getFlatActions()));
            } else {
                $classes[] = $action::class;
            }
        }

        return $classes;
    }

    public function test_fixed_soft_deletable_resources_configure_trashed_filter_actions_and_route_binding(): void
    {
        $resources = [
            ProductResource::class,
            EmployeesResource::class,
            DeviceModelResource::class,
            AdminRoleResource::class,
            TenantRoleResource::class,
            FinanceAccountCategoryResource::class,
            WorkShiftResource::class,
        ];

        $host = $this->makeTableHost();

        foreach ($resources as $resourceClass) {
            $routeQuery = $resourceClass::getRecordRouteBindingEloquentQuery();
            $this->assertContains(
                SoftDeletingScope::class,
                $routeQuery->removedScopes(),
                "{$resourceClass} must remove SoftDeletingScope in getRecordRouteBindingEloquentQuery()."
            );

            $table = $resourceClass::table(Table::make($host));

            $filterClasses = array_map(fn ($filter) => $filter::class, $table->getFilters());
            $this->assertContains(
                TrashedFilter::class,
                $filterClasses,
                "{$resourceClass} table must include TrashedFilter."
            );

            $recordActionClasses = $this->flattenActionClasses($table->getRecordActions());
            $this->assertContains(RestoreAction::class, $recordActionClasses, "{$resourceClass} table must include RestoreAction.");
            $this->assertContains(ForceDeleteAction::class, $recordActionClasses, "{$resourceClass} table must include ForceDeleteAction.");

            $toolbarActionClasses = $this->flattenActionClasses($table->getToolbarActions());
            if (in_array(DeleteBulkAction::class, $toolbarActionClasses, true)) {
                $this->assertContains(RestoreBulkAction::class, $toolbarActionClasses, "{$resourceClass} table must include RestoreBulkAction.");
                $this->assertContains(ForceDeleteBulkAction::class, $toolbarActionClasses, "{$resourceClass} table must include ForceDeleteBulkAction.");
            }

            $pages = $resourceClass::getPages();
            if (isset($pages['edit'])) {
                $editClass = $pages['edit']->getPage();
                $method = new \ReflectionMethod($editClass, 'getHeaderActions');
                $headerActionClasses = $this->flattenActionClasses($method->invoke(new $editClass));
                $this->assertContains(RestoreAction::class, $headerActionClasses, "{$editClass} must include RestoreAction.");
                $this->assertContains(ForceDeleteAction::class, $headerActionClasses, "{$editClass} must include ForceDeleteAction.");
            }
        }
    }

    public function test_central_and_tenant_roles_can_query_and_restore_soft_deleted_records(): void
    {
        (require database_path('migrations/2025_11_24_003140_create_permission_tables.php'))->up();
        (require database_path('migrations/2025_11_24_084815_add_custom_fields_to_roles_table.php'))->up();

        $centralRole = CentralRole::create(['name' => 'temp_central_role', 'guard_name' => 'web']);
        $centralRole->delete();

        $this->assertNull(CentralRole::find($centralRole->id));
        $this->assertNotNull(CentralRole::onlyTrashed()->find($centralRole->id));
        $this->assertNotNull(AdminRoleResource::resolveRecordRouteBinding($centralRole->id));

        $centralRole->restore();
        $this->assertNotNull(CentralRole::find($centralRole->id));

        $tenantRole = TenantRole::create(['name' => 'temp_tenant_role', 'guard_name' => 'tenant']);
        $tenantRole->delete();

        $this->assertNull(TenantRole::find($tenantRole->id));
        $this->assertNotNull(TenantRole::onlyTrashed()->find($tenantRole->id));
        $this->assertNotNull(TenantRoleResource::resolveRecordRouteBinding($tenantRole->id));

        $tenantRole->restore();
        $this->assertNotNull(TenantRole::find($tenantRole->id));
    }

    public function test_product_soft_delete_preserves_image_resolves_route_binding_and_force_delete_cleans_up(): void
    {
        foreach ([
            '2025_12_10_043540_create_units_table',
            '2025_12_10_080126_create_brands_table',
            '2025_12_10_091521_create_products_table',
            '2025_12_10_125944_create_product_variants_table',
        ] as $migration) {
            (require database_path("migrations/tenant/{$migration}.php"))->up();
        }

        Storage::fake('public');
        Storage::disk('public')->put('images/product/test-cable.jpg', 'img-bytes');

        $product = Product::create([
            'code' => 'PRD-SOFT-01',
            'name' => 'Soft Delete Cable',
            'type' => 'product',
            'image' => 'images/product/test-cable.jpg',
        ]);

        $product->delete();

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertTrue(
            Storage::disk('public')->exists('images/product/test-cable.jpg'),
            'Soft-deleting a product must preserve its uploaded image so restoring does not break it.'
        );
        $this->assertSame(
            $product->id,
            ProductResource::resolveRecordRouteBinding($product->id)?->id,
            'ProductResource route binding must resolve soft-deleted products.'
        );

        $product->restore();
        $this->assertFalse($product->fresh()->trashed());
        $this->assertTrue(Storage::disk('public')->exists('images/product/test-cable.jpg'));

        $product->forceDelete();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertFalse(
            Storage::disk('public')->exists('images/product/test-cable.jpg'),
            'Force-deleting a product must delete its uploaded image from storage.'
        );
    }

    public function test_work_shift_soft_deletes_restores_and_resolves_via_resource_route_binding(): void
    {
        (require database_path('migrations/tenant/2026_04_24_133521_create_work_schedules_table.php'))->up();

        WorkShift::$isCreatingDefault = true;
        try {
            $shift = WorkShift::create([
                'name' => 'Shift Pagi',
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
            ]);
        } finally {
            WorkShift::$isCreatingDefault = false;
        }

        $shift->delete();

        $this->assertSoftDeleted('work_shifts', ['id' => $shift->id]);
        $this->assertSame($shift->id, WorkShiftResource::resolveRecordRouteBinding($shift->id)?->id);

        $shift->restore();
        $this->assertFalse($shift->fresh()->trashed());

        $shift->forceDelete();
        $this->assertDatabaseMissing('work_shifts', ['id' => $shift->id]);
    }

    public function test_product_restore_is_blocked_when_max_product_quota_is_reached(): void
    {
        (require database_path('migrations/0001_01_01_000000_create_users_table.php'))->up();
        require_once database_path('migrations/2019_09_15_000010_create_tenants_table.php');
        (new \CreateTenantsTable)->up();
        DB::table('users')->insert(['id' => 1, 'name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'unused']);

        $file = tempnam(database_path(), 'quota-restore-');
        try {
            DB::table('tenants')->insert([
                'id' => 'quota-restore',
                'user_id' => 1,
                'data' => json_encode(['tenancy_db_name' => basename($file)]),
            ]);
            tenancy()->initialize('quota-restore');

            foreach ([
                '2025_12_10_043540_create_units_table',
                '2025_12_10_080126_create_brands_table',
                '2025_12_10_091521_create_products_table',
                '2026_09_03_122153_create_tenant_feature_limits_table',
                '2026_09_03_122159_create_tenant_feature_toggles_table',
            ] as $migration) {
                (require database_path("migrations/tenant/{$migration}.php"))->up();
            }

            DB::table('tenant_feature_limits')->insert([
                'feature_code' => 'max_product',
                'feature_type' => 'limit',
                'max_value' => '1',
                'is_expired' => false,
                'synced_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            \App\Models\Tenant::flushFeatureCache();

            $first = Product::create(['code' => 'P-1', 'name' => 'First', 'type' => 'product']);
            $first->delete();

            $second = Product::create(['code' => 'P-2', 'name' => 'Second', 'type' => 'product']);

            $this->assertFalse(
                $first->restore(),
                'Restoring a soft-deleted product must be blocked when MAX_PRODUCT quota is already full.'
            );
            $this->assertTrue($first->fresh()->trashed());

            $second->delete();
            $this->assertTrue($first->restore(), 'Restoring must succeed once a quota slot is available.');
            $this->assertFalse($first->fresh()->trashed());
        } finally {
            tenancy()->end();
            \App\Models\Tenant::flushFeatureCache();
            @unlink($file);
        }
    }
}
