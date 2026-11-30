<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Enums\TenantFeature;
use App\Filament\Admin\Resources\Tenants\Schemas\TenantForm;
use App\Filament\Tenant\Pages\AttendancePage;
use App\Filament\Tenant\Pages\PosPage;
use App\Filament\Tenant\Pages\Reports\FinanceReportPage;
use App\Filament\Tenant\Pages\Reports\HrReportPage;
use App\Filament\Tenant\Pages\Reports\InventoryReportPage;
use App\Filament\Tenant\Pages\Settings\Actions\ResolveAvailableFeatures;
use App\Filament\Tenant\Pages\Settings\Forms\FeatureModuleForm;
use App\Filament\Tenant\Pages\Settings\SettingsPage;
use App\Filament\Tenant\Resources\AttendanceCorrections\AttendanceCorrectionResource;
use App\Filament\Tenant\Resources\Attendances\AttendanceResource;
use App\Filament\Tenant\Resources\Clients\ClientResource;
use App\Filament\Tenant\Resources\Discounts\DiscountResource;
use App\Filament\Tenant\Resources\EmployeeAssignments\EmployeeAssignmentResource;
use App\Filament\Tenant\Resources\Employees\EmployeesResource;
use App\Filament\Tenant\Resources\FinanceExpenses\FinanceExpenseResource;
use App\Filament\Tenant\Resources\GoodsReceipts\GoodsReceiptsResource;
use App\Filament\Tenant\Resources\PurchaseOrders\PurchaseOrderResource;
use App\Filament\Tenant\Resources\Repairs\RepairWarrantyClaims\RepairWarrantyClaimResource;
use App\Filament\Tenant\Resources\Sales\SaleResource;
use App\Filament\Tenant\Resources\Stocks\StockResource;
use App\Filament\Tenant\Resources\Suppliers\SupplierResource;
use App\Filament\Tenant\Resources\Taxes\TaxResource;
use App\Http\Middleware\CheckAttendanceMiddleware;
use App\Models\Tenant;
use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\User;
use Filament\Facades\Filament;
use Filament\Schemas\Schema;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

function check(bool $condition, string $message): void
{
    if (! $condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }
    echo "PASS: {$message}" . PHP_EOL;
}

// 1. Enum metadata & grouping checks
$groups = TenantFeature::moduleGroups();
foreach (TenantFeature::cases() as $case) {
    check(array_key_exists($case->moduleGroup(), $groups), "TenantFeature::{$case->name} maps to valid moduleGroup '{$case->moduleGroup()}'");
}
check(
    TenantFeature::PURCHASE_ORDER->defaultLabel() === 'Pembelian & Penerimaan Barang (PO, GR, Supplier)',
    'PURCHASE_ORDER default label reflects PO, GR, Supplier bundle'
);
check(TenantFeature::ATTENDANCE->parentFeature() === TenantFeature::EMPLOYEE, 'ATTENDANCE parent is EMPLOYEE');
check(TenantFeature::ATTENDANCE_GEOFENCE->parentFeature() === TenantFeature::ATTENDANCE, 'ATTENDANCE_GEOFENCE parent is ATTENDANCE');

$tenant = Tenant::find('schienetren') ?? Tenant::first();
if (! $tenant) {
    echo "SKIP: No tenant available in database.\n";
    exit(0);
}

$originalStoreMode = $tenant->store_mode;
$originalToggles = [];

try {
    tenancy()->initialize($tenant);
    $originalToggles = DB::table('tenant_feature_toggles')->get()->map(fn ($r) => (array) $r)->toArray();

    // Ensure owner/bypass user is authenticated for resource access checks
    $owner = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['owner', 'super_admin', 'admin']))->first() ?? User::first();
    check($owner !== null, 'Found tenant user for access checks');
    Auth::shouldUse('tenant');
    Auth::setUser($owner);
    Filament::setCurrentPanel(Filament::getPanel('tenant'));

    // Ensure all toggles start ON for baseline tests
    foreach (TenantFeature::cases() as $case) {
        if ($case === TenantFeature::TENANT) {
            continue;
        }
        FeatureToggle::updateOrCreate(
            ['feature_code' => $case->value],
            ['is_enabled' => true]
        );
    }
    Tenant::flushFeatureCache();

    // 2. Parent-child cascade: EMPLOYEE OFF disables all HR sub-features even if child toggles are ON
    $tenant->store_mode = 'service';
    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::EMPLOYEE->value], ['is_enabled' => false]);
    Tenant::flushFeatureCache();

    foreach ([
        TenantFeature::ATTENDANCE,
        TenantFeature::ATTENDANCE_GEOFENCE,
        TenantFeature::LEAVE,
        TenantFeature::HOLIDAY,
        TenantFeature::SHIFT_MANAGEMENT,
        TenantFeature::PAYROLL,
        TenantFeature::SKILL_MANAGEMENT,
    ] as $child) {
        check(
            $tenant->hasFeatureCode($child) === false,
            "Cascade: {$child->value} is false when EMPLOYEE is OFF (even if child toggle is ON)"
        );
    }

    // 2b. EMPLOYEE ON, ATTENDANCE OFF -> ATTENDANCE_GEOFENCE false, LEAVE true
    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::EMPLOYEE->value], ['is_enabled' => true]);
    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::ATTENDANCE->value], ['is_enabled' => false]);
    Tenant::flushFeatureCache();

    check($tenant->hasFeatureCode(TenantFeature::ATTENDANCE) === false, 'ATTENDANCE is false when toggled OFF');
    check($tenant->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) === false, 'Cascade: ATTENDANCE_GEOFENCE is false when ATTENDANCE is OFF');
    check($tenant->hasFeatureCode(TenantFeature::LEAVE) === true, 'LEAVE stays true when EMPLOYEE is ON and ATTENDANCE is OFF');

    // 3. Minimalist Retail Tenant: Stock + POS + Purchasing + Reports ONLY (no Employee, no Attendance, no Finance, no Repair)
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
        TenantFeature::ADVANCED_REPORTS->value => true,
    ] as $code => $enabled) {
        FeatureToggle::updateOrCreate(['feature_code' => $code], ['is_enabled' => $enabled]);
    }
    Tenant::flushFeatureCache();

    // 3a. Blocked resources/pages
    check(EmployeesResource::canViewAny() === false, 'Retail Minimalist: EmployeesResource blocked');
    check(EmployeeAssignmentResource::canViewAny() === false, 'Retail Minimalist: EmployeeAssignmentResource blocked');
    check(AttendanceResource::canViewAny() === false, 'Retail Minimalist: AttendanceResource blocked');
    check(AttendanceCorrectionResource::canViewAny() === false, 'Retail Minimalist: AttendanceCorrectionResource blocked');
    check(AttendancePage::canAccess() === false, 'Retail Minimalist: AttendancePage blocked');
    check(FinanceExpenseResource::canAccess() === false, 'Retail Minimalist: FinanceExpenseResource blocked');
    check(HrReportPage::canAccess() === false, 'Retail Minimalist: HrReportPage blocked');
    check(RepairWarrantyClaimResource::canViewAny() === false, 'Retail Minimalist: RepairWarrantyClaimResource blocked');

    // 3b. Accessible resources/pages (including untouched Discount, Tax, Client)
    check(PosPage::canAccess() === true, 'Retail Minimalist: PosPage accessible');
    check(SaleResource::canViewAny() === true, 'Retail Minimalist: SaleResource accessible');
    check(PurchaseOrderResource::canViewAny() === true, 'Retail Minimalist: PurchaseOrderResource accessible');
    check(GoodsReceiptsResource::canViewAny() === true, 'Retail Minimalist: GoodsReceiptsResource accessible');
    check(SupplierResource::canViewAny() === true, 'Retail Minimalist: SupplierResource accessible');
    check(StockResource::canViewAny() === true, 'Retail Minimalist: StockResource accessible');
    check(InventoryReportPage::canAccess() === true, 'Retail Minimalist: InventoryReportPage accessible');
    check(FinanceReportPage::canAccess() === true, 'Retail Minimalist: FinanceReportPage accessible');
    check(DiscountResource::canViewAny() === true, 'Retail Minimalist: DiscountResource remains accessible');
    check(TaxResource::canViewAny() === true, 'Retail Minimalist: TaxResource remains accessible');
    check(ClientResource::canAccess() === true, 'Retail Minimalist: ClientResource remains accessible');

    // 3c. Report tabs adapt to enabled modules
    check(HrReportPage::availableTabs() === [], 'Retail Minimalist: HrReportPage has 0 tabs');
    check(
        InventoryReportPage::availableTabs() === ['valuation', 'movements', 'opnames', 'transfers', 'purchases'],
        'Retail Minimalist: InventoryReportPage exposes all enabled inventory/purchasing tabs'
    );
    check(
        FinanceReportPage::availableTabs() === ['cashflow', 'profit_loss', 'payables'],
        'Retail Minimalist: FinanceReportPage hides receivables & expenses tabs'
    );

    // 3d. CheckAttendanceMiddleware bypasses redirect & sets fallback branch for non-bypass user
    $nonBypassUser = User::whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['owner', 'super_admin', 'admin']))->first();
    if ($nonBypassUser) {
        Auth::setUser($nonBypassUser);
        session()->forget('current_branch_id');
        $middleware = new CheckAttendanceMiddleware();
        $request = Request::create('/admin', 'GET');
        $response = $middleware->handle($request, fn () => new Response('OK', 200));
        check($response->getStatusCode() === 200 && $response->getContent() === 'OK', 'CheckAttendanceMiddleware bypasses redirect when ATTENDANCE is OFF');
        check(session('current_branch_id') !== null, 'CheckAttendanceMiddleware sets fallback current_branch_id for non-bypass user');
        Auth::setUser($owner);
    }

    // 4. Purchasing OFF hides SupplierResource & purchasing report tabs
    FeatureToggle::updateOrCreate(['feature_code' => TenantFeature::PURCHASE_ORDER->value], ['is_enabled' => false]);
    Tenant::flushFeatureCache();

    check(SupplierResource::canViewAny() === false, 'Purchasing OFF: SupplierResource blocked');
    check(PurchaseOrderResource::canViewAny() === false, 'Purchasing OFF: PurchaseOrderResource blocked');
    check(GoodsReceiptsResource::canViewAny() === false, 'Purchasing OFF: GoodsReceiptsResource blocked');
    check(! in_array('purchases', InventoryReportPage::availableTabs(), true), 'Purchasing OFF: InventoryReportPage hides purchases tab');
    check(! in_array('payables', FinanceReportPage::availableTabs(), true), 'Purchasing OFF: FinanceReportPage hides payables tab');

    // 5. Grouped FeatureModuleForm & Central TenantForm build cleanly
    $limits = (new ResolveAvailableFeatures())->execute();
    $featureTab = FeatureModuleForm::make($limits);
    check($featureTab !== null, 'FeatureModuleForm::make() builds grouped module tab cleanly');

    $settingsPage = new SettingsPage();
    $settingsSchema = $settingsPage->form(Schema::make($settingsPage));
    check(count($settingsSchema->getComponents()) === 1, 'SettingsPage::form() builds cleanly under retail minimalist state');

    echo "ALL MODULAR FEATURE SELF-CHECKS PASSED!" . PHP_EOL;
} finally {
    $tenant->store_mode = $originalStoreMode;
    if (tenancy()->initialized) {
        DB::table('tenant_feature_toggles')->delete();
        if (! empty($originalToggles)) {
            DB::table('tenant_feature_toggles')->insert($originalToggles);
        }
    }
    Tenant::flushFeatureCache();
}
