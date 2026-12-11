<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Concerns\HasAuditActions;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Tables\AuditProductTable;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Models\Tenant\Product;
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

    /**
     * Tampilkan progres sesi audit berjalan, peringatan bila ada draft menggantung,
     * serta petunjuk B14 bahwa layar Audit khusus produk yang sudah tercatat di cabang ini.
     */
    public function getSubheading(): ?string
    {
        if (! $this->branchId) {
            return __('Please select a branch first to start or continue a Stock Opname (Audit).');
        }

        $branchScopeHint = __('Only products already recorded in this branch are shown. For new or unrecorded physical items, use Purchase, Stock Transfer, or Stock Adjustment.');

        if ($this->stockOpname?->status === 'in_progress') {
            $totalProducts = Product::query()
                ->where('type', 'product')
                ->whereHas('stocks', fn ($q) => $q->where('branch_id', $this->branchId))
                ->count();

            $countedProducts = $this->stockOpname->items()
                ->distinct('product_id')
                ->count('product_id');

            return __('Active session :ref — :counted of :total products counted (uncounted products will remain unchanged when posted). :hint', [
                'ref' => $this->stockOpname->reference,
                'counted' => $countedProducts,
                'total' => $totalProducts,
                'hint' => $branchScopeHint,
            ]);
        }

        $pendingDraft = StockOpname::query()
            ->where('branch_id', $this->branchId)
            ->where('type', 'regular')
            ->where('status', 'draft')
            ->latest('id')
            ->first();

        if ($pendingDraft) {
            return __('Draft audit :ref is still pending review/posting in this branch. Post, edit, or cancel it from the Stock Opname List before starting a new audit.', [
                'ref' => $pendingDraft->reference,
            ]);
        }

        return $branchScopeHint;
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

                $candidate = StockOpname::find($id);

                // Validasi token edit: hanya izinkan opname regular berstatus draft/in_progress
                // agar record posted, canceled, atau initial tidak bisa dibuka kembali lewat URL token.
                if (
                    ! $candidate
                    || $candidate->type !== 'regular'
                    || ! in_array($candidate->status, ['draft', 'in_progress'], true)
                ) {
                    Notification::make()
                        ->title(__('This Stock Audit can no longer be edited.'))
                        ->warning()
                        ->send();

                    redirect(StockOpnameResource::getUrl('index', ['tab' => 'audit']));

                    return;
                }

                $this->stockOpname = $candidate;

                session(['current_branch_id' => $this->stockOpname->branch_id]);
                $this->branchId = $this->stockOpname->branch_id;
                if ($action == 'edit' && $this->stockOpname->status === 'draft') {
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

        // Deteksi hanya sesi audit regular yang sedang berjalan (in_progress).
        // Tidak memuat opname posted/canceled hari ini agar cabang bebas memulai audit baru kapan saja.
        if (! $this->stockOpname) {
            $this->stockOpname = StockOpname::query()
                ->where('type', 'regular')
                ->where('status', 'in_progress')
                ->where('branch_id', $this->branchId)
                ->latest('id')
                ->first();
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
