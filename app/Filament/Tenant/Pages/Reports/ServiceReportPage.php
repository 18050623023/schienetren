<?php

namespace App\Filament\Tenant\Pages\Reports;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Pages\Reports\Concerns\InteractsWithReportBranch;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Brand;
use App\Models\Tenant\DeviceType;
use App\Models\Tenant\EmployeeAssignment;
use App\Models\Tenant\Repair;
use App\Models\Tenant\RepairTechnician;
use App\Models\Tenant\User;
use App\Services\Reports\ServiceReportService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ServiceReportPage extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithReportBranch {
        resolvedFilters as baseResolvedFilters;
    }

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWrenchScrewdriver;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $navigationLabel = 'Service & Analytics Report';

    public function getTitle(): string
    {
        return __('Integrated Service Operations & Analytics Report');
    }

    protected string $view = 'filament.tenant.pages.reports.service-report-page';

    public ?array $data = [];

    public string $activeTab = 'operations'; // 'operations', 'technicians', 'fault_trends', 'crm', 'warranty'

    /**
     * Hak akses laporan servis untuk Owner, Admin, CS, dan Teknisi/Manager.
     */
    public static function canAccess(): bool
    {
        if (! tenant_has_service_module() || ! tenant()->hasFeatureCode(TenantFeature::ADVANCED_REPORTS)) {
            return false;
        }

        $user = Auth::user();
        if (! $user) {
            return false;
        }

        $allowedRoles = array_merge(
            (array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']),
            (array) settingTenant('tenant_cs_roles', ['customer_service']),
            (array) settingTenant('tenant_technical_roles', ['teknisi', 'technician']),
            ['manager', 'head_technician']
        );

        return $user->hasRole($allowedRoles);
    }

    public function mount(): void
    {
        $branchId = session('current_branch_id');

        $this->form->fill([
            'branch_id' => $branchId,
            'date_from' => Carbon::now()->startOfMonth()->toDateString(),
            'date_to' => Carbon::now()->endOfMonth()->toDateString(),
            'status' => null,
            'received_by' => static::isLockedToOwnReceiver() ? Auth::id() : null,
            'technician_id' => static::isLockedToOwnTechnician() ? static::currentUserTechnicianAssignmentId(branchId: $branchId) : null,
            'brand_id' => null,
            'device_type_id' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Service Report & Period Filters'))
                    ->description(__('Filter data by branch, entry/claim date range, assigned technician, device type, or brand.'))
                    ->schema([
                        Grid::make([
                            'default' => 1,
                            'sm' => 2,
                            'lg' => 4,
                        ])->schema([
                            Select::make('branch_id')
                                ->label('Branch')
                                ->placeholder(__('All Branches'))
                                ->options(Branch::pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->disabled(fn (): bool => ! $this->canSwitchBranch())
                                ->dehydrated()
                                ->afterStateUpdated(function (Set $set): void {
                                    // Reset filter personil saat cabang berubah agar tidak tertinggal pilihan dari cabang lain
                                    $set('received_by', null);
                                    $set('technician_id', null);
                                })
                                ->live(),

                            DatePicker::make('date_from')
                                ->label('From Date')
                                ->default(Carbon::now()->startOfMonth())
                                ->live(),

                            DatePicker::make('date_to')
                                ->label('To Date')
                                ->default(Carbon::now()->endOfMonth())
                                ->live(),

                            Select::make('received_by')
                                ->label('Received By')
                                ->placeholder(__('All Receivers'))
                                ->default(fn (): ?int => static::isLockedToOwnReceiver() ? Auth::id() : null)
                                ->hidden(fn (): bool => static::isLockedToOwnReceiver())
                                ->options(function (Get $get): array {
                                    $branchId = $get('branch_id');
                                    $receiverRoles = array_merge(
                                        (array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']),
                                        (array) settingTenant('tenant_cs_roles', ['customer_service']),
                                        ['manager']
                                    );

                                    // Tampilkan admin/CS sesuai cabang aktif atau yang pernah tercatat sebagai penerima tiket
                                    return User::query()
                                        ->when($branchId, function ($query) use ($branchId) {
                                            $query->where(fn ($q) => $q
                                                ->inBranch($branchId)
                                                ->orWhereIn('id', Repair::where('branch_id', $branchId)->whereNotNull('received_by')->select('received_by'))
                                            );
                                        })
                                        ->where(fn ($q) => $q
                                            ->whereHas('roles', fn ($r) => $r->whereIn('name', $receiverRoles))
                                            ->orWhereIn('id', Repair::whereNotNull('received_by')->select('received_by'))
                                        )
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->toArray();
                                })
                                ->searchable()
                                ->preload()
                                ->live(),

                            Select::make('technician_id')
                                ->label('Technician')
                                ->placeholder(__('All Technicians'))
                                ->default(fn (): ?int => static::isLockedToOwnTechnician() ? static::currentUserTechnicianAssignmentId(branchId: session('current_branch_id')) : null)
                                ->hidden(fn (): bool => static::isLockedToOwnTechnician())
                                ->options(function (Get $get): array {
                                    $branchId = $get('branch_id');
                                    $technicalRoles = array_merge(
                                        (array) settingTenant('tenant_technical_roles', ['teknisi', 'technician']),
                                        ['head_technician']
                                    );

                                    // Filter hanya teknisi (atau assignment yang pernah menangani servis) sesuai cabang terpilih
                                    return EmployeeAssignment::with(['employee.user', 'branch'])
                                        ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                                        ->where(fn ($q) => $q
                                            ->whereHas('employee.user.roles', fn ($r) => $r->whereIn('name', $technicalRoles))
                                            ->orWhereIn('id', RepairTechnician::select('employee_assignment_id'))
                                        )
                                        ->get()
                                        ->mapWithKeys(function ($assignment) use ($branchId) {
                                            $name = $assignment->employee?->name ?? __('Employee #:id', ['id' => $assignment->id]);
                                            $branchSuffix = ! $branchId && $assignment->branch ? ' - '.$assignment->branch->name : '';

                                            return [$assignment->id => $name.$branchSuffix];
                                        })
                                        ->toArray();
                                })
                                ->searchable()
                                ->preload()
                                ->live(),

                            Select::make('brand_id')
                                ->label('Brand')
                                ->placeholder(__('All Brands'))
                                ->options(Brand::pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->live(),

                            Select::make('device_type_id')
                                ->label('Device Type')
                                ->placeholder(__('All Types'))
                                ->options(DeviceType::pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->live(),
                        ]),
                    ])
                    ->collapsible(),
            ])
            ->statePath('data');
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['operations', 'technicians', 'fault_trends', 'crm', 'warranty'])) {
            $this->activeTab = $tab;
        }
    }

    /**
     * Role CS (di luar bypass/manager) dikunci ke tiket yang diterimanya sendiri.
     */
    public static function isLockedToOwnReceiver(?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        $unrestrictedRoles = array_merge(
            (array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']),
            ['manager']
        );

        return ! $user->hasRole($unrestrictedRoles)
            && $user->hasRole((array) settingTenant('tenant_cs_roles', ['customer_service']));
    }

    /**
     * Role teknisi (di luar bypass/manager/head_technician) dikunci ke pengerjaannya sendiri.
     */
    public static function isLockedToOwnTechnician(?User $user = null): bool
    {
        $user ??= Auth::user();

        if (! $user instanceof User) {
            return false;
        }

        $unrestrictedRoles = array_merge(
            (array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']),
            ['manager', 'head_technician']
        );

        return ! $user->hasRole($unrestrictedRoles)
            && $user->hasRole((array) settingTenant('tenant_technical_roles', ['teknisi', 'technician']));
    }

    /**
     * Ambil employee_assignment_id milik user aktif (prioritas assignment aktif di cabang terpilih).
     */
    public static function currentUserTechnicianAssignmentId(?User $user = null, ?int $branchId = null): ?int
    {
        $user ??= Auth::user();
        $employeeId = $user instanceof User ? $user->employees?->id : null;

        if (! $employeeId) {
            return null;
        }

        return EmployeeAssignment::query()
            ->where('employee_id', $employeeId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->latest('start_date')
            ->value('id')
            ?? EmployeeAssignment::query()
                ->where('employee_id', $employeeId)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->latest('start_date')
                ->value('id');
    }

    /**
     * Kunci filter branch_id, received_by, dan technician_id di sisi server sesuai hak akses role.
     *
     * @return array<string, mixed>
     */
    protected function resolvedFilters(): array
    {
        $filters = $this->baseResolvedFilters();

        if (static::isLockedToOwnReceiver()) {
            $filters['received_by'] = Auth::id();
        }

        if (static::isLockedToOwnTechnician()) {
            // Gunakan -1 jika akun teknisi belum punya EmployeeAssignment agar tidak menampilkan data semua teknisi
            $filters['technician_id'] = static::currentUserTechnicianAssignmentId(branchId: $filters['branch_id'] ?? null) ?? -1;
        }

        return $filters;
    }

    public function getReportDataProperty(): array
    {
        $service = app(ServiceReportService::class);
        $filters = $this->resolvedFilters();

        return match ($this->activeTab) {
            'technicians' => $service->getTechnicianPerformanceReport($filters),
            'fault_trends' => $service->getDeviceFaultAnalyticsReport($filters),
            'crm' => $service->getCustomerInsightsReport($filters),
            'warranty' => $service->getWarrantyClaimReport($filters),
            default => $service->getServiceOperationsReport($filters),
        };
    }

    public function exportCsv()
    {
        $service = app(ServiceReportService::class);
        $filters = $this->resolvedFilters();

        return $service->exportCsv($this->activeTab, $filters);
    }

    public function printReport(): void
    {
        $params = array_merge($this->resolvedFilters(), [
            'tab' => $this->activeTab,
        ]);

        $url = route('tenant.reports.service.print', array_filter($params));
        $this->dispatch('open-print-tab', url: $url);
    }
}
