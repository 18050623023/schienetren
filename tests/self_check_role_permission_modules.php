<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\Permissions\PermissionResource;
use App\Models\Tenant;
use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\Permission;
use App\Models\Tenant\Role;
use App\Services\PermissionService;
use Database\Seeders\TenantRetailRolesSeeder;
use Filament\Schemas\Components\Section;
use Illuminate\Support\Facades\DB;

function assertCheck(bool $condition, string $message): void
{
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }
    echo "PASS: {$message}" . PHP_EOL;
}

$service = app(PermissionService::class);
$groups = $service->getTenantPermissionGroups();
$slugMap = $service->getTenantSlugModuleMap();

// 1. Central Admin panel schema builds cleanly without tenant context
$centralSections = $service->getDynamicPermissionSchema('admin', \Spatie\Permission\Models\Permission::class);
assertCheck(is_array($centralSections), 'Central Admin getDynamicPermissionSchema() builds cleanly outside tenancy');

$tenant = Tenant::find('schienetren') ?? Tenant::first();
if (! $tenant) {
    echo "SKIP: No tenant available in database.\n";
    exit(0);
}

$originalStoreMode = $tenant->store_mode;
$originalToggles = [];
$tempRoleId = null;

try {
    tenancy()->initialize($tenant);
    $originalToggles = DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray();

    // 2. Every DB permission slug is mapped explicitly to a valid module group
    $dbSlugs = Permission::query()
        ->pluck('name')
        ->map(fn (string $n) => $service->extractSlugFromPermissionName($n))
        ->unique()
        ->values()
        ->all();

    foreach ($dbSlugs as $slug) {
        assertCheck(array_key_exists($slug, $slugMap), "DB permission slug '{$slug}' is explicitly mapped");
        assertCheck(array_key_exists($slugMap[$slug]['group'], $groups), "Slug '{$slug}' maps to valid group '{$slugMap[$slug]['group']}'");
    }

    // 3. Minimalist Retail Tenant scenario (only Stock, POS, Purchasing, Reports ON; Repair, HR, Finance OFF)
    $tenant->store_mode = 'retail';
    foreach ([
        TenantFeature::EMPLOYEE->value => false,
        TenantFeature::ATTENDANCE->value => false,
        TenantFeature::FINANCE_EXPENSE->value => false,
        TenantFeature::FINANCE_ADVANCE->value => false,
        TenantFeature::POS->value => true,
        TenantFeature::PURCHASE_ORDER->value => true,
        TenantFeature::STOCK_OPNAME->value => true,
        TenantFeature::STOCK_TRANSFER->value => true,
        TenantFeature::MAX_BRANCH->value => true,
    ] as $code => $enabled) {
        FeatureToggle::updateOrCreate(['feature_code' => $code], ['is_enabled' => $enabled]);
    }
    Tenant::flushFeatureCache();

    // 3a. Grouped schema only includes active module categories
    $moduleSections = $service->getDynamicPermissionSchema('tenant', Permission::class);
    $renderedGroupLabels = array_map(fn (Section $s) => $s->getHeading(), $moduleSections);

    assertCheck(! in_array('Operasional Servis (Repair)', $renderedGroupLabels, true), 'Retail Minimalist: Repair module group hidden in RoleForm');
    assertCheck(! in_array('Keuangan (Finance)', $renderedGroupLabels, true), 'Retail Minimalist: Finance module group hidden in RoleForm');
    assertCheck(! in_array('HR Lifecycle', $renderedGroupLabels, true), 'Retail Minimalist: HR Lifecycle module group hidden in RoleForm');
    assertCheck(in_array('Penjualan Ritel & Inventori', $renderedGroupLabels, true), 'Retail Minimalist: Retail & Inventory group visible in RoleForm');
    assertCheck(in_array('Master Data Umum', $renderedGroupLabels, true), 'Retail Minimalist: Master Data group visible in RoleForm');
    assertCheck(in_array('Hak Akses & Keamanan', $renderedGroupLabels, true), 'Retail Minimalist: Access Control group visible in RoleForm');

    // 3b. PermissionResource query excludes inactive module permissions
    $visiblePermNames = PermissionResource::getEloquentQuery()->pluck('name')->all();
    foreach (['viewAny:repair', 'viewAny:device_model', 'viewAny:employee', 'viewAny:attendance', 'viewAny:attendance_correction', 'viewAny:hr_payroll', 'viewAny:finance_expense', 'viewAny:finance_journal'] as $blockedPerm) {
        assertCheck(! in_array($blockedPerm, $visiblePermNames, true), "Retail Minimalist: PermissionResource hides '{$blockedPerm}'");
    }
    foreach (['viewAny:sale', 'viewAny:purchase_order', 'viewAny:supplier', 'viewAny:stock', 'viewAny:product', 'viewAny:client'] as $allowedPerm) {
        assertCheck(in_array($allowedPerm, $visiblePermNames, true), "Retail Minimalist: PermissionResource shows '{$allowedPerm}'");
    }

    // 4. Non-destructive save: hidden module permissions are preserved when role is edited while module is OFF
    $tempRole = Role::create(['name' => '__self_check_role_' . uniqid(), 'guard_name' => 'tenant']);
    $tempRoleId = $tempRole->id;
    $tempRole->syncPermissions(['viewAny:employee', 'viewAny:attendance', 'viewAny:sale']);

    // Edit role while EMPLOYEE & ATTENDANCE are OFF: form only submits active module permission (viewAny:sale, create:sale)
    $service->syncRolePermissionsForTenant(
        role: $tempRole,
        formPermissions: ['sale' => ['viewAny:sale', 'create:sale']],
        preserveInactive: true,
    );
    $tempRole->refresh();
    $afterSavePerms = $tempRole->permissions->pluck('name')->all();

    assertCheck(in_array('viewAny:sale', $afterSavePerms, true) && in_array('create:sale', $afterSavePerms, true), 'Non-destructive save updates active module permissions');
    assertCheck(in_array('viewAny:employee', $afterSavePerms, true) && in_array('viewAny:attendance', $afterSavePerms, true), 'Non-destructive save preserves inactive module permissions in DB');

    // Module labels for role only reflect currently enabled modules
    $roleLabelsWhileHrOff = $service->getModuleLabelsForPermissions($afterSavePerms);
    assertCheck($roleLabelsWhileHrOff === ['Penjualan Ritel & Inventori'], 'RolesTable module badge excludes inactive HR permissions');

    // Turn EMPLOYEE & ATTENDANCE back ON -> preserved HR permissions immediately appear again
    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::EMPLOYEE->value], ['is_enabled' => true]);
    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::ATTENDANCE->value], ['is_enabled' => true]);
    Tenant::flushFeatureCache();

    $roleLabelsWhileHrOn = $service->getModuleLabelsForPermissions($afterSavePerms);
    assertCheck(in_array('HR Lifecycle', $roleLabelsWhileHrOn, true), 'Preserved HR permissions automatically restore module scope when HR is re-enabled');

    // 5. Verify existing retail tenant (if present) has retail roles & zero service roles
    $retailTenant = Tenant::where('store_mode', 'retail')->first();
    if ($retailTenant) {
        $retailTenant->run(function () use ($service) {
            assertCheck(! Role::withTrashed()->whereIn('name', ['teknisi', 'customer_service'])->exists(), 'Retail tenant has zero teknisi/customer_service roles');
            foreach (['owner', 'kasir', 'gudang'] as $expectedRole) {
                $r = Role::where('name', $expectedRole)->first();
                assertCheck($r !== null, "Retail tenant has default role '{$expectedRole}'");
                $hasRepairPerm = $r->permissions->pluck('name')->contains(fn (string $p) => str_ends_with($p, ':repair') || str_ends_with($p, ':device_model'));
                assertCheck(! $hasRepairPerm, "Retail role '{$expectedRole}' has no repair/device_model permissions");
            }
        });
    }

    echo "ALL ROLE & PERMISSION MODULE SELF-CHECKS PASSED!" . PHP_EOL;
} finally {
    if ($tempRoleId !== null && tenancy()->initialized) {
        Role::withTrashed()->where('id', $tempRoleId)->forceDelete();
    }
    $tenant->store_mode = $originalStoreMode;
    if (tenancy()->initialized) {
        DB::table('tenant_feature_toggles')->delete();
        if (! empty($originalToggles)) {
            DB::table('tenant_feature_toggles')->insert($originalToggles);
        }
    }
    Tenant::flushFeatureCache();
}
