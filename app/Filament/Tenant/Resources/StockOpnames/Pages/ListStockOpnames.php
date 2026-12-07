<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Filament\Tenant\Resources\Stocks\StockResource;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListStockOpnames extends ListRecords
{
    protected static string $resource = StockOpnameResource::class;

    public function getTitle(): string
    {
        return tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME)
            ? __('Stock Opname')
            : __('Initial Stock History');
    }

    /**
     * Tombol header dinamis sesuai state sesi audit cabang aktif (tanpa sub-navigasi kiri).
     * Pintu masuk Initial Stock berada di halaman Stocks (ListStocks).
     */
    protected function getHeaderActions(): array
    {
        $hasOpname = (bool) tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME);
        if (! $hasOpname) {
            return [
                Action::make('back_to_stocks')
                    ->label(__('Back to Stocks'))
                    ->icon('heroicon-o-arrow-left')
                    ->color('gray')
                    ->outlined()
                    ->url(StockResource::getUrl('index')),
            ];
        }

        $branchId = session('current_branch_id');

        if ($branchId) {
            $activeAudit = StockOpname::query()
                ->where('branch_id', $branchId)
                ->where('type', 'regular')
                ->where('status', 'in_progress')
                ->latest('id')
                ->first();

            if ($activeAudit) {
                return [
                    Action::make('continue_active_audit')
                        ->label(__('Continue Active Audit'))
                        ->icon('heroicon-o-play')
                        ->color('warning')
                        ->url(StockOpnameResource::getUrl('audit')),
                ];
            }

            $pendingDraft = StockOpname::query()
                ->where('branch_id', $branchId)
                ->where('type', 'regular')
                ->where('status', 'draft')
                ->latest('id')
                ->first();

            if ($pendingDraft) {
                return [
                    Action::make('review_draft_audit')
                        ->label(__('Review & Post Draft'))
                        ->icon('heroicon-o-clipboard-document-check')
                        ->color('warning')
                        ->visible(fn (): bool => StockOpnameResource::canView($pendingDraft))
                        ->url(StockOpnameResource::getUrl('view', ['record' => $pendingDraft])),
                ];
            }

            $hasStock = Stock::where('branch_id', $branchId)->exists();
            if (! $hasStock) {
                return [
                    Action::make('go_to_stocks')
                        ->label(__('Go to Stocks (Initial Stock)'))
                        ->icon('heroicon-o-cube')
                        ->color('primary')
                        ->url(StockResource::getUrl('index')),
                ];
            }
        }

        return [
            Action::make('start_stock_audit')
                ->label(__('Start Stock Audit'))
                ->icon('heroicon-o-clipboard-document-check')
                ->color('primary')
                ->url(StockOpnameResource::getUrl('audit')),
        ];
    }

    public function getSubheading(): ?string
    {
        $hasOpname = (bool) tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME);
        $branchId = session('current_branch_id');

        if (! $hasOpname) {
            return __('Displays Initial Stock records. To perform periodic physical stock discrepancy audits, please enable the Stock Opname feature.');
        }

        if ($branchId && ! Stock::where('branch_id', $branchId)->exists()) {
            return __('This branch does not have recorded stock yet. Set up Initial Stock from the Stocks page before starting a Stock Audit.');
        }

        return null;
    }

    public function getTabs(): array
    {
        $hasOpname = (bool) tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME);
        $tabs = [];

        if ($hasOpname) {
            $tabs['audit'] = Tab::make(__('Stock Opname (Audit)'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('type', '=', 'regular'));
        }

        $tabs['initial'] = Tab::make(__('Initial Stock'))
            ->modifyQueryUsing(fn (Builder $query) => $query->where('type', '=', 'initial'));

        return $tabs;
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME) ? 'audit' : 'initial';
    }
}
