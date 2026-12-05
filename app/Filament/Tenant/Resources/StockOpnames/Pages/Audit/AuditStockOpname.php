<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Concerns\HasAuditActions;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Tables\AuditProductTable;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use Filament\Notifications\Notification;
use Filament\Panel\Concerns\HasUnsavedChangesAlerts;
use Filament\Resources\Pages\Page;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Livewire\Attributes\Url;

class AuditStockOpname extends Page implements HasTable
{
    use HasAuditActions;
    use HasUnsavedChangesAlerts;
    use InteractsWithTable;

    protected static string $resource = StockOpnameResource::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(array $parameters = []): bool
    {
        return tenant()->hasFeatureCode(TenantFeature::STOCK_OPNAME);
    }

    public function getTitle(): string
    {
        return __('Audit Stock Opname');
    }

    public function getSubNavigation(): array
    {
        return static::getResource()::getSubNavigation();
    }

    protected string $view =
        'filament.tenant.resources.stock-opnames.pages.audit-stock-opname';

    #[Url]
    public ?string $token = null;

    public array $items = [];

    public ?int $branchId = null;

    public ?StockOpname $stockOpname = null;

    public function mount(): void
    {
        abort_unless(tenant()->hasFeatureCode(TenantFeature::STOCK_OPNAME), 403, __('Stock Opname feature is not active.'));

        $this->branchId = filled(session('current_branch_id')) ? (int) session('current_branch_id') : null;

        if (! $this->branchId) {
            Notification::make()
                ->title(__('Please select a branch first'))
                ->warning()
                ->send();

            return;
        }

        $stock = Stock::where('branch_id', $this->branchId)->exists();
        // dd($stock);
        if (! $stock) {
            Notification::make()
                ->title(__('Stock is not available yet. Please post stock first in Stock Opname List'))
                ->warning()
                ->send();

            return;
        }

        // Dari daftar stock opname dengan token
        if ($this->token) {
            try {
                [$id, $action] = explode('|', Crypt::decryptString($this->token));

                $this->stockOpname = StockOpname::find($id);

                session(['current_branch_id' => $this->stockOpname->branch_id]);
                $this->branchId = $this->stockOpname->branch_id;
                if ($action == 'edit') {
                    $this->stockOpname->update([
                        'status' => 'in_progress',
                    ]);
                }
            } catch (\Throwable $e) {
                Notification::make()
                    ->title(__('Invalid audit token'))
                    ->danger()
                    ->send();

                redirect(StockOpnameResource::getUrl('index'));

                return;
            }
        }

        // deteksi apakah ada stock opname sedang berjalan
        $stockOpname = StockOpname::query()
            ->where('status', 'in_progress')
            ->where('branch_id', $this->branchId)
            ->exists();

        if ($stockOpname) {
            $this->stockOpname = StockOpname::query()
                ->where('status', 'in_progress')
                ->where('branch_id', $this->branchId)
                ->first();
        }

        // deteksi apakah ada stock opname hari ini
        if (! $this->stockOpname) {

            if (! session()->has('current_branch_id')) {
                Notification::make()
                    ->title(__('Please select a branch first'))
                    ->warning()
                    ->send();

                return;
            }

            $this->stockOpname = StockOpname::query()
                ->where('branch_id', $this->branchId)
                ->where('type', 'regular')
                ->whereDate('date', today())
                ->latest()
                ->first();
            // dd($this->id);
        }

        // ⛔ FINAL GUARD
        // if (! $this->stockOpname) {
        //     Notification::make()
        //         ->title('Stock opname hari ini belum tersedia')
        //         ->danger()
        //         ->send();

        //     $this->redirect(StockOpnameResource::getUrl('index'));
        //     return;
        // }

        // session(['current_branch_id' => $this->stockOpname->branch_id]);
        // $this->branchId = $this->stockOpname->branch_id;
    }

    // public function mount(Request $request): void
    // {

    //     $stockOpnameId = $request->get('stock_opname_id');

    //     // 🔁 JIKA DARI TABLE ACTION
    //     if ($stockOpnameId) {
    //         $this->stockOpname = StockOpname::find($stockOpnameId);
    //     }

    //     if (! session()->has('current_branch_id') || session('current_branch_id') == 0) {
    //         Notification::make()
    //             ->title('Silakan pilih branch terlebih dahulu')
    //             ->warning()
    //             ->send();

    //         return;
    //     }else {

    //         $this->branchId = session('current_branch_id');
    //     }

    //     $this->stockOpname = StockOpname::query()
    //         ->where('branch_id', $this->branchId)
    //         ->where('type', 'regular')
    //         ->whereDate('date', today())
    //         ->latest()
    //         ->first();
    // }

    public function table(Table $table): Table
    {
        return AuditProductTable::make(
            table: $table,
            branchId: $this->branchId ?? 0,
            stockOpname: $this->stockOpname
        );
    }

    protected function getUnsavedChangesAlertHeading(): string
    {
        return __('Unsaved changes!');
    }

    protected function getUnsavedChangesAlertDescription(): string
    {
        return __('If you leave this audit page, all unsaved data will be lost.');
    }

    protected function getUnsavedChangesAlertCancelButtonLabel(): string
    {
        return __('Stay on page');
    }

    protected function getUnsavedChangesAlertConfirmButtonLabel(): string
    {
        return __('Leave page');
    }
}
