<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Filament\Tenant\Pages\Dashboard\CsDashboard;
use App\Filament\Tenant\Pages\Dashboard\TechnicianDashboard;
use App\Filament\Tenant\Pages\Reports\ServiceReportPage;
use App\Filament\Tenant\Pages\TechnicianBoard;
use App\Filament\Tenant\Resources\CustomerReceivables\CustomerReceivableResource;
use App\Filament\Tenant\Resources\DeviceModels\DeviceModelResource;
use App\Filament\Tenant\Resources\DeviceTypes\DeviceTypeResource;
use App\Filament\Tenant\Resources\Repairs\RepairResource;
use App\Filament\Tenant\Resources\SkillEmployees\SkillEmployeeResource;
use App\Filament\Tenant\Resources\SkillLevels\SkillLevelResource;
use App\Filament\Tenant\Resources\SkillSpecializations\SkillSpecializationResource;
use App\Livewire\ClientRepairStatus;
use App\Models\Tenant;
use App\Models\Tenant\DeviceType;
use App\Models\Tenant\Repair;
use App\Models\Tenant\SkillEmployee;
use App\Models\Tenant\User as TenantUser;
use App\Policies\Tenant\DeviceTypePolicy;
use App\Policies\Tenant\RepairPolicy;
use App\Policies\Tenant\SkillEmployeePolicy;
use App\Services\TenantManagerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

echo "Running self-check for Tahap 1.3 (service & skill gates in retail vs service mode)...\n";

$tenant = Tenant::first();
assert($tenant !== null, 'Minimal satu tenant harus tersedia untuk self-check.');

$originalLimits = $tenant->run(fn () => DB::table('tenant_feature_limits')->get()->map(fn ($r) => (array) $r)->toArray());
$originalToggles = $tenant->run(fn () => DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray());

try {
    $tenant->run(fn () => DB::table('tenant_feature_toggles')->delete());

    // === SKENARIO 1: RETAIL MODE (bahkan dengan user owner/super_admin & semua fitur di DB ON) ===
    $retailTenant = clone $tenant;
    $retailTenant->setAttribute('store_mode', 'retail');
    TenantManagerService::syncCustomFeatures($retailTenant, TenantManagerService::getDefaultBypassFeatures());

    tenancy()->initialize($retailTenant);
    $tenantUser = TenantUser::first();
    assert($tenantUser !== null, 'Minimal satu user tenant harus tersedia.');
    Auth::setUser($tenantUser);

    // 1a. Tenant::hasFeatureCode() menolak semua fitur service-only
    assert(tenant()->hasFeatureCode(TenantFeature::MAX_MONTHLY_REPAIR) === false, 'MAX_MONTHLY_REPAIR harus false di retail.');
    assert(tenant()->hasFeatureCode(TenantFeature::KANBAN_TECHNICIAN) === false, 'KANBAN_TECHNICIAN harus false di retail.');
    assert(tenant()->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT) === false, 'SKILL_MANAGEMENT harus false di retail.');
    assert(tenant()->hasFeatureCode(TenantFeature::POS) === true, 'POS harus tetap true di retail.');

    // 1b. Repair::checkMonthlyRepairLimit() langsung disabled
    $limitCheck = Repair::checkMonthlyRepairLimit();
    assert($limitCheck->passed === false, 'Repair::checkMonthlyRepairLimit() harus gagal di mode retail.');

    // 1c. Seluruh Resource servis & skill menolak viewAny & getAuthorizationResponse (termasuk super_admin)
    foreach ([
        RepairResource::class,
        DeviceTypeResource::class,
        DeviceModelResource::class,
        CustomerReceivableResource::class,
        SkillEmployeeResource::class,
        SkillLevelResource::class,
        SkillSpecializationResource::class,
    ] as $resourceClass) {
        assert($resourceClass::canViewAny() === false, "{$resourceClass}::canViewAny() harus false di mode retail.");
        assert($resourceClass::canAccess() === false, "{$resourceClass}::canAccess() harus false di mode retail.");
        assert($resourceClass::getAuthorizationResponse('create')->denied() === true, "{$resourceClass}::getAuthorizationResponse(create) harus denied di mode retail.");
    }
    assert(RepairResource::canCreate() === false, 'RepairResource::canCreate() harus false di mode retail.');

    // 1d. Policy before() menolak semua ability pada mode retail
    assert((new RepairPolicy())->before($tenantUser, 'viewAny') === false, 'RepairPolicy::before() harus false di retail.');
    assert((new DeviceTypePolicy())->before($tenantUser, 'viewAny') === false, 'DeviceTypePolicy::before() harus false di retail.');
    assert((new SkillEmployeePolicy())->before($tenantUser, 'viewAny') === false, 'SkillEmployeePolicy::before() harus false di retail.');

    // 1e. Pages khusus servis menolak akses
    assert(TechnicianBoard::canAccess() === false, 'TechnicianBoard::canAccess() harus false di retail.');
    assert(ServiceReportPage::canAccess() === false, 'ServiceReportPage::canAccess() harus false di retail.');
    assert(CsDashboard::canAccess() === false, 'CsDashboard::canAccess() harus false di retail.');
    assert(TechnicianDashboard::canAccess() === false, 'TechnicianDashboard::canAccess() harus false di retail.');

    // 1f. Public tracking /cek-status (ClientRepairStatus::mount) harus 404 di retail
    $notFoundThrown = false;
    try {
        (new ClientRepairStatus())->mount();
    } catch (HttpException $e) {
        $notFoundThrown = $e->getStatusCode() === 404;
    }
    assert($notFoundThrown === true, 'ClientRepairStatus::mount() harus abort 404 di mode retail.');

    tenancy()->end();
    echo "[PASS] Mode RETAIL memblokir seluruh resource, policy, page, limit, dan /cek-status servis & skill.\n";

    // === SKENARIO 2: SERVICE MODE (zero regression) ===
    $serviceTenant = clone $tenant;
    $serviceTenant->setAttribute('store_mode', 'service');
    TenantManagerService::syncCustomFeatures($serviceTenant, TenantManagerService::getDefaultBypassFeatures());

    tenancy()->initialize($serviceTenant);
    Auth::setUser($tenantUser);

    assert(tenant()->hasFeatureCode(TenantFeature::MAX_MONTHLY_REPAIR) === true, 'MAX_MONTHLY_REPAIR harus true di service.');
    assert(tenant()->hasFeatureCode(TenantFeature::KANBAN_TECHNICIAN) === true, 'KANBAN_TECHNICIAN harus true di service.');
    assert(tenant()->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT) === true, 'SKILL_MANAGEMENT harus true di service.');
    assert(Repair::checkMonthlyRepairLimit()->passed === true, 'Repair::checkMonthlyRepairLimit() harus lolos di service dengan kuota unlimited.');
    assert((new RepairPolicy())->before($tenantUser, 'viewAny') === null, 'RepairPolicy::before() harus null (delegasi ke method policy) di service.');
    assert((new DeviceTypePolicy())->before($tenantUser, 'viewAny') === null, 'DeviceTypePolicy::before() harus null di service.');
    assert((new SkillEmployeePolicy())->before($tenantUser, 'viewAny') === null, 'SkillEmployeePolicy::before() harus null di service.');

    // Uji edge case: jika max_monthly_repair tidak ada di tenant_feature_limits (false), tidak boleh dianggap unlimited
    DB::table('tenant_feature_limits')->where('feature_code', TenantFeature::MAX_MONTHLY_REPAIR->value)->delete();
    Tenant::flushFeatureCache();
    assert(Repair::checkMonthlyRepairLimit()->passed === false, 'Repair::checkMonthlyRepairLimit() harus ditolak jika fitur tidak ada di paket (false).');

    tenancy()->end();
    echo "[PASS] Mode SERVICE tetap berfungsi normal tanpa regresi & edge case maxLimit=false tertutup.\n";
} finally {
    if (tenancy()->initialized) {
        tenancy()->end();
    }
    $tenant->run(function () use ($originalLimits, $originalToggles) {
        DB::table('tenant_feature_limits')->delete();
        if (!empty($originalLimits)) {
            DB::table('tenant_feature_limits')->insert($originalLimits);
        }
        DB::table('tenant_feature_toggles')->delete();
        if (!empty($originalToggles)) {
            DB::table('tenant_feature_toggles')->insert($originalToggles);
        }
    });
    Tenant::flushFeatureCache();
}

echo "ALL TAHAP 1.3 SELF-CHECKS PASSED!\n";
