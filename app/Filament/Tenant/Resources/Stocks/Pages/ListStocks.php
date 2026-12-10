<?php

namespace App\Filament\Tenant\Resources\Stocks\Pages;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Imports\StockAdjustmentSerialImporter;
use App\Filament\Tenant\Imports\TenantImporter;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Filament\Tenant\Resources\Stocks\Actions\AdjustStockAction;
use App\Filament\Tenant\Resources\Stocks\StockResource;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListStocks extends ListRecords
{
    protected static string $resource = StockResource::class;

    /**
     * Header kontekstual 3-state untuk pintu masuk Initial Stock di halaman Stocks:
     * 1. Belum setup (stok 0 & tanpa draft) -> Setup Initial Stock + Import Initial Stock (Stock Adjustment disembunyikan).
     * 2. Draft Initial Stock aktif -> Review & Post Draft (kuning).
     * 3. Sudah aktif/posted -> Stock Adjustment + Import Stock In (SN) + link sekunder Initial Stock History (read-only).
     */
    protected function getHeaderActions(): array
    {
        $branchId = session('current_branch_id');
        $canAdjustStock = (bool) auth('tenant')->user()?->canAny(['create:stock', 'update:stock']);

        if ($branchId) {
            $activeDraft = StockOpname::query()
                ->where('branch_id', $branchId)
                ->where('type', 'initial')
                ->where('status', 'draft')
                ->latest('id')
                ->first();

            if ($activeDraft) {
                return [
                    Action::make('review_initial_draft')
                        ->label(__('Review & Post Draft'))
                        ->icon('heroicon-o-clipboard-document-check')
                        ->color('warning')
                        ->visible(fn (): bool => StockOpnameResource::canView($activeDraft))
                        ->url(StockOpnameResource::getUrl('view', ['record' => $activeDraft])),
                ];
            }

            $postedInitial = StockOpname::query()
                ->where('branch_id', $branchId)
                ->where('type', 'initial')
                ->where('status', 'posted')
                ->latest('id')
                ->first();

            $hasActiveStock = Stock::where('branch_id', $branchId)->where('stock', '>', 0)->exists();

            // State 1: cabang baru (0 stok & belum pernah initial stock).
            if (! $postedInitial && ! $hasActiveStock) {
                return [
                    Action::make('setup_initial_stock')
                        ->label(__('Setup Initial Stock'))
                        ->icon('heroicon-o-plus-circle')
                        ->color('primary')
                        ->visible(fn (): bool => StockOpnameResource::canCreate())
                        ->url(StockOpnameResource::getUrl('create')),
                    TenantImporter::makeInitialImportGroup(),
                ];
            }

            // State 3: cabang sudah aktif -> tampilkan Stock Adjustment, Import Stock In (SN), & tautan arsip Initial Stock.
            $actions = [];

            if ($canAdjustStock) {
                $actions[] = AdjustStockAction::makeHeaderAction();
                $actions[] = StockAdjustmentSerialImporter::makeAction();
            }

            if ($postedInitial && StockOpnameResource::canView($postedInitial)) {
                $actions[] = Action::make('initial_stock_history')
                    ->label(__('Initial Stock History'))
                    ->icon('heroicon-o-clock')
                    ->color('gray')
                    ->outlined()
                    ->url(StockOpnameResource::getUrl('view', ['record' => $postedInitial]));
            }

            return $actions;
        }

        // Mode All Branches: rangkum seluruh state lintas cabang aktif.
        $draftInitials = StockOpname::query()
            ->where('type', 'initial')
            ->where('status', 'draft')
            ->latest('id')
            ->get();

        $hasAnyPostedInitial = StockOpname::where('type', 'initial')->where('status', 'posted')->exists();
        $hasAnyActiveStock = Stock::where('stock', '>', 0)->exists();
        $hasEligibleBranch = Branch::where('is_active', true)
            ->whereDoesntHave('stockOpnames', fn ($q) => $q->where('type', 'initial'))
            ->whereDoesntHave('stocks', fn ($q) => $q->where('stock', '>', 0))
            ->exists();

        $actions = [];

        if ($draftInitials->isNotEmpty()) {
            $singleDraft = $draftInitials->count() === 1 ? $draftInitials->first() : null;
            $canOpenDraft = $singleDraft
                ? StockOpnameResource::canView($singleDraft)
                : StockOpnameResource::canViewAny();

            if ($canOpenDraft) {
                $actions[] = Action::make('review_initial_draft')
                    ->label(__('Review & Post Draft'))
                    ->icon('heroicon-o-clipboard-document-check')
                    ->color('warning')
                    ->url($singleDraft
                        ? StockOpnameResource::getUrl('view', ['record' => $singleDraft])
                        : StockOpnameResource::getUrl('index', ['tab' => 'initial'])
                    );
            }
        }

        if ($hasEligibleBranch) {
            $isSecondary = $hasAnyActiveStock || $hasAnyPostedInitial;

            $actions[] = Action::make('setup_initial_stock')
                ->label(__('Setup Initial Stock'))
                ->icon('heroicon-o-plus-circle')
                ->color($isSecondary ? 'gray' : 'primary')
                ->outlined($isSecondary)
                ->visible(fn (): bool => StockOpnameResource::canCreate())
                ->url(StockOpnameResource::getUrl('create'));

            $actions[] = TenantImporter::makeInitialImportGroup();
        }

        if (($hasAnyActiveStock || $hasAnyPostedInitial) && $canAdjustStock) {
            $actions[] = AdjustStockAction::makeHeaderAction();
            $actions[] = StockAdjustmentSerialImporter::makeAction();
        }

        if ($hasAnyPostedInitial && StockOpnameResource::canViewAny()) {
            $actions[] = Action::make('initial_stock_history')
                ->label(__('Initial Stock History'))
                ->icon('heroicon-o-clock')
                ->color('gray')
                ->outlined()
                ->url(StockOpnameResource::getUrl('index', ['tab' => 'initial']));
        }

        return $actions;
    }

    public function getSubheading(): ?string
    {
        $branchId = session('current_branch_id');

        if ($branchId) {
            $activeDraft = StockOpname::query()
                ->where('branch_id', $branchId)
                ->where('type', 'initial')
                ->where('status', 'draft')
                ->latest('id')
                ->first();

            if ($activeDraft) {
                return __('Draft Initial Stock (:ref) is awaiting review & posting. Branch stock balance remains 0 until posted.', [
                    'ref' => $activeDraft->reference,
                ]);
            }

            $hasPostedInitial = StockOpname::where('branch_id', $branchId)->where('type', 'initial')->where('status', 'posted')->exists();
            $hasActiveStock = Stock::where('branch_id', $branchId)->where('stock', '>', 0)->exists();

            if (! $hasPostedInitial && ! $hasActiveStock) {
                return tenant()?->hasFeatureCode(TenantFeature::DATA_IMPORT)
                    ? __('This branch does not have an opening stock balance yet. Use Setup Initial Stock or Import Initial Stock to record opening stock.')
                    : __('This branch does not have an opening stock balance yet. Use Setup Initial Stock to record opening stock.');
            }

            return null;
        }

        $draftCount = StockOpname::where('type', 'initial')->where('status', 'draft')->count();
        if ($draftCount > 0) {
            return __('There are :count Initial Stock draft(s) awaiting review & posting.', ['count' => $draftCount]);
        }

        return null;
    }
}
