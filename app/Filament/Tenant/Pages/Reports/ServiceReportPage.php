<?php

namespace App\Filament\Tenant\Pages\Reports;

use App\Enums\TenantFeature;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Brand;
use App\Models\Tenant\DeviceType;
use App\Models\Tenant\EmployeeAssignment;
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
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class ServiceReportPage extends Page implements HasForms
{
    use InteractsWithForms;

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
        $this->form->fill([
            'branch_id' => session('current_branch_id'),
            'date_from' => Carbon::now()->startOfMonth()->toDateString(),
            'date_to' => Carbon::now()->endOfMonth()->toDateString(),
            'status' => null,
            'technician_id' => null,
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
                            'lg' => 3,
                            'xl' => 6,
                        ])->schema([
                            Select::make('branch_id')
                                ->label('Branch')
                                ->placeholder(__('All Branches'))
                                ->options(Branch::pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->live(),

                            DatePicker::make('date_from')
                                ->label('From Date')
                                ->default(Carbon::now()->startOfMonth())
                                ->live(),

                            DatePicker::make('date_to')
                                ->label('To Date')
                                ->default(Carbon::now()->endOfMonth())
                                ->live(),

                            Select::make('technician_id')
                                ->label('Technician')
                                ->placeholder(__('All Technicians'))
                                ->options(function () {
                                    return EmployeeAssignment::with('employee.user')
                                        ->get()
                                        ->mapWithKeys(function ($assignment) {
                                            $name = $assignment->employee?->name ?? __('Employee #:id', ['id' => $assignment->id]);

                                            return [$assignment->id => $name];
                                        });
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

    public function getReportDataProperty(): array
    {
        $service = app(ServiceReportService::class);
        $filters = $this->data ?? [];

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
        $filters = $this->data ?? [];

        return $service->exportCsv($this->activeTab, $filters);
    }

    public function printReport(): void
    {
        $params = array_merge($this->data ?? [], [
            'tab' => $this->activeTab,
        ]);

        $url = route('tenant.reports.service.print', array_filter($params));
        $this->dispatch('open-print-tab', url: $url);
    }
}
