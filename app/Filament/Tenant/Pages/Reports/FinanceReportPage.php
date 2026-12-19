<?php

namespace App\Filament\Tenant\Pages\Reports;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Pages\Reports\Concerns\InteractsWithReportBranch;
use App\Models\Tenant\Branch;
use App\Models\Tenant\PaymentMethod;
use App\Services\Reports\FinanceReportService;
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

class FinanceReportPage extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithReportBranch;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $navigationLabel = 'Financial Report';

    public function getTitle(): string
    {
        return __('Financial & Store Cash Report');
    }

    protected string $view = 'filament.tenant.pages.reports.finance-report-page';

    public ?array $data = [];

    public string $activeTab = 'cashflow'; // 'cashflow', 'profit_loss', 'receivables', 'payables', 'expenses'

    /**
     * Membatasi hak akses laporan keuangan hanya untuk Owner, Super Admin, Admin, dan Manager.
     */
    public static function canAccess(): bool
    {
        if (! tenant()->hasFeatureCode(TenantFeature::ADVANCED_REPORTS)) {
            return false;
        }

        $user = Auth::user();
        if (! $user) {
            return false;
        }

        $allowedRoles = array_merge(
            (array) settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']),
            ['manager', 'finance', 'head_finance']
        );

        return $user->hasRole($allowedRoles);
    }

    public function mount(): void
    {
        $this->form->fill([
            'branch_id' => session('current_branch_id'),
            'date_from' => Carbon::now()->startOfMonth()->toDateString(),
            'date_to' => Carbon::now()->endOfMonth()->toDateString(),
            'payment_method_id' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Period & Financial Filters'))
                    ->description(__('Filter financial transactions by branch, date range, or cash/bank payment method.'))
                    ->schema([
                        Grid::make([
                            'default' => 1,
                            'sm' => 2,
                            'lg' => 4,
                        ])->schema([
                            Select::make('branch_id')
                                ->label('Store Branch')
                                ->placeholder(__('All Branches'))
                                ->options(Branch::pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->disabled(fn (): bool => ! $this->canSwitchBranch())
                                ->dehydrated()
                                ->live(),

                            DatePicker::make('date_from')
                                ->label('From Date')
                                ->default(Carbon::now()->startOfMonth())
                                ->live(),

                            DatePicker::make('date_to')
                                ->label('To Date')
                                ->default(Carbon::now()->endOfMonth())
                                ->live(),

                            Select::make('payment_method_id')
                                ->label('Payment Method')
                                ->placeholder(__('All Cash/Bank Methods'))
                                ->options(PaymentMethod::pluck('name', 'id'))
                                ->searchable()
                                ->preload()
                                ->live(),
                        ]),
                    ])
                    ->collapsible(),
            ])
            ->statePath('data');
    }

    /**
     * Daftar tab laporan keuangan berdasarkan fitur & mode toko tenant.
     *
     * @return list<string>
     */
    public static function availableTabs(): array
    {
        $tenant = tenant();
        $tabs = ['cashflow', 'profit_loss'];

        if (tenant_has_service_module()) {
            $tabs[] = 'receivables';
        }
        if ($tenant?->hasFeatureCode(TenantFeature::PURCHASE_ORDER)) {
            $tabs[] = 'payables';
        }
        if ($tenant?->hasFeatureCode(TenantFeature::FINANCE_EXPENSE)) {
            $tabs[] = 'expenses';
        }

        return $tabs;
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, static::availableTabs(), true)) {
            $this->activeTab = $tab;
        }
    }

    public function getReportDataProperty(): array
    {
        $service = app(FinanceReportService::class);
        $filters = $this->resolvedFilters();

        return match ($this->activeTab) {
            'profit_loss' => $service->getProfitLossReport($filters),
            'receivables' => $service->getCustomerReceivablesReport($filters),
            'payables' => $service->getSupplierPayablesReport($filters),
            'expenses' => $service->getExpensesReport($filters),
            default => $service->getCashFlowReport($filters),
        };
    }

    public function exportCsv()
    {
        $service = app(FinanceReportService::class);
        $filters = $this->resolvedFilters();

        return $service->exportCsv($this->activeTab, $filters);
    }

    public function printReport(): void
    {
        $params = array_merge($this->resolvedFilters(), [
            'tab' => $this->activeTab,
        ]);

        $url = route('tenant.reports.finance.print', array_filter($params));
        $this->dispatch('open-print-tab', url: $url);
    }
}
