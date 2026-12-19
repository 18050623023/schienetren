<?php

namespace App\Filament\Tenant\Pages\Reports;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Pages\Reports\Concerns\InteractsWithReportBranch;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Product;
use App\Services\Reports\InventoryReportService;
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

class InventoryReportPage extends Page implements HasForms
{
    use InteractsWithForms;
    use InteractsWithReportBranch;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Reports';

    protected static ?string $navigationLabel = 'Inventory & Warehouse Report';

    public function getTitle(): string
    {
        return __('Inventory & Warehouse Report');
    }

    protected string $view = 'filament.tenant.pages.reports.inventory-report-page';

    public ?array $data = [];

    public string $activeTab = 'valuation'; // 'valuation', 'movements', 'opnames', 'transfers', 'purchases'

    /**
     * Membatasi hak akses hanya untuk Owner, Admin, dan Gudang/Logistik.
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

        return $user->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin']))
            || $user->hasRole(['warehouse', 'logistic', 'manager']);
    }

    public function mount(): void
    {
        $currentBranchId = session('current_branch_id');

        $this->form->fill([
            'branch_id' => $currentBranchId,
            'date_from' => Carbon::now()->startOfMonth()->toDateString(),
            'date_to' => Carbon::now()->endOfMonth()->toDateString(),
            'product_id' => null,
            'direction' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Inventory & Period Filters'))
                    ->description(__('Filter data by branch, date range, product, or stock movement direction.'))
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
                                ->live(),

                            DatePicker::make('date_from')
                                ->label('From Date')
                                ->default(Carbon::now()->startOfMonth())
                                ->live(),

                            DatePicker::make('date_to')
                                ->label('To Date')
                                ->default(Carbon::now()->endOfMonth())
                                ->live(),

                            Select::make('product_id')
                                ->label('Product / Spare Part')
                                ->placeholder(__('All Products'))
                                ->options(function () {
                                    return Product::with('brand')
                                        ->get()
                                        ->mapWithKeys(fn ($p) => [$p->id => ($p->brand?->name ? $p->brand->name.' - ' : '').$p->name]);
                                })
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
     * Daftar tab laporan stok & gudang berdasarkan fitur tenant.
     *
     * @return list<string>
     */
    public static function availableTabs(): array
    {
        $tenant = tenant();
        $tabs = ['valuation', 'movements'];

        if ($tenant?->hasFeatureCode(TenantFeature::STOCK_OPNAME)) {
            $tabs[] = 'opnames';
        }
        if ($tenant?->hasFeatureCode(TenantFeature::STOCK_TRANSFER)) {
            $tabs[] = 'transfers';
        }
        if ($tenant?->hasFeatureCode(TenantFeature::PURCHASE_ORDER)) {
            $tabs[] = 'purchases';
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
        $service = app(InventoryReportService::class);
        $filters = $this->resolvedFilters();

        return match ($this->activeTab) {
            'movements' => $service->getStockMovementReport($filters),
            'opnames' => $service->getStockOpnameReport($filters),
            'transfers' => $service->getStockTransferReport($filters),
            'purchases' => $service->getPurchasingReport($filters),
            default => $service->getStockValuationReport($filters),
        };
    }

    public function exportCsv()
    {
        $service = app(InventoryReportService::class);
        $filters = $this->resolvedFilters();

        return match ($this->activeTab) {
            'movements' => $service->exportStockMovementCsv($filters),
            'opnames' => $service->exportStockOpnameCsv($filters),
            'transfers' => $service->exportStockTransferCsv($filters),
            'purchases' => $service->exportPurchasingCsv($filters),
            default => $service->exportStockValuationCsv($filters),
        };
    }

    public function printReport(): void
    {
        $params = array_merge($this->resolvedFilters(), [
            'tab' => $this->activeTab,
        ]);

        $url = route('tenant.reports.inventory.print', array_filter($params));
        $this->dispatch('open-print-tab', url: $url);
    }
}
