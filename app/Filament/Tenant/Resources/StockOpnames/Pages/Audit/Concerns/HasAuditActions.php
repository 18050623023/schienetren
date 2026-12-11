<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Concerns;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions\ActionStatus;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support\AuditStockOpnameHelper;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support\ModalDescriptions;
use App\Filament\Tenant\Resources\StockOpnames\StockOpnameResource;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

trait HasAuditActions
{
    protected function getHeaderActions(): array
    {
        $actions = [];

        if (! $this->branchId) {
            return $actions;
        }

        $stock = Stock::where('branch_id', $this->branchId)->exists();

        // Aturan 1 sesi aktif per cabang: hanya memblokir Start Audit jika ada sesi regular
        // yang masih in_progress atau draft (audit posted/canceled tidak menghalangi audit baru).
        $pendingRegularDraft = StockOpname::query()
            ->where('branch_id', $this->branchId)
            ->where('type', 'regular')
            ->where('status', 'draft')
            ->latest('id')
            ->first();

        if (! $this->stockOpname && $stock && ! $pendingRegularDraft) {
            $actions[] =
                Action::make('mulai_audit')
                    ->label(__('Start Audit'))
                    ->color('primary')
                    ->requiresConfirmation()
                    ->action(fn () => $this->startAudit())
                    ->modalHeading(__('Start Stock Opname Audit'))
                    ->modalDescription(ModalDescriptions::mulaiAudit())
                    ->modalCancelActionLabel(__('Cancel'))
                    ->modalSubmitActionLabel(__('Start'));
        }

        if (! $this->stockOpname && $pendingRegularDraft && StockOpnameResource::canView($pendingRegularDraft)) {
            $actions[] = Action::make('review_pending_draft')
                ->label(__('Review & Post Draft'))
                ->color('warning')
                ->url(StockOpnameResource::getUrl('view', ['record' => $pendingRegularDraft]));
        }

        if ($this->stockOpname?->status === 'in_progress') {
            $actions[] =
                Action::make('selesai_audit')
                    ->label(__('Finish Counting'))
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(fn () => $this->finishAudit())
                    ->modalHeading(__('Finish Counting & Save as Draft'))
                    ->modalDescription(ModalDescriptions::selesaiAudit())
                    ->modalSubmitActionLabel(__('Save as Draft'));

            $actions[] =
                Action::make('batal_audit')
                    ->label(__('Cancel Audit'))
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('Cancel Stock Audit'))
                    ->modalDescription(ModalDescriptions::stockAuditCancel())
                    ->action(function () {
                        ActionStatus::stockAuditCancel($this->stockOpname);
                        $this->redirect(StockOpnameResource::getUrl('index', ['tab' => 'audit']));
                    });
        }

        return $actions;
    }

    protected function startAudit(): void
    {
        abort_unless(tenant()->hasFeatureCode(TenantFeature::STOCK_OPNAME), 403, __('Stock Opname feature is not active.'));

        // Guard sisi server agar tidak bisa membuat 2 sesi audit aktif bersamaan di 1 cabang.
        $hasActiveSession = StockOpname::query()
            ->where('branch_id', $this->branchId)
            ->where('type', 'regular')
            ->whereIn('status', ['in_progress', 'draft'])
            ->exists();

        if ($hasActiveSession) {
            Notification::make()
                ->title(__('An active or draft Stock Audit already exists for this branch.'))
                ->warning()
                ->send();

            return;
        }

        $this->stockOpname = StockOpname::create([
            'branch_id' => $this->branchId,
            'reference' => AuditStockOpnameHelper::generateReference(),
            'date' => today(),
            'type' => 'regular',
            'status' => 'in_progress',
            'created_by' => Filament::auth()->id(),
        ]);

        Notification::make()
            ->title(__('Starting stock opname. Please pause transactions temporarily.'))
            ->info()
            ->send();

        redirect(request()->header('Referer'));
    }

    protected function finishAudit(): void
    {
        abort_unless(tenant()->hasFeatureCode(TenantFeature::STOCK_OPNAME), 403, __('Stock Opname feature is not active.'));

        // Aturan Partial Audit: minimal 1 produk harus sudah dihitung sebelum audit dapat diselesaikan.
        if (! $this->stockOpname || ! $this->stockOpname->items()->exists()) {
            Notification::make()
                ->title(__('No products have been counted yet'))
                ->body(__('Please count at least one product before finishing, or cancel this audit session.'))
                ->warning()
                ->send();

            return;
        }

        $this->stockOpname->update([
            'status' => 'draft',
            'created_at' => now(),
        ]);

        Notification::make()
            ->title(__('Counting finished — saved as Draft'))
            ->body(__('Branch stock balance has not changed yet. Review discrepancies below, then click Post Audit to apply changes.'))
            ->success()
            ->send();

        // Arahkan langsung ke halaman Review Draft Audit agar user bisa langsung cek selisih & klik Post Audit.
        redirect(StockOpnameResource::getUrl('view', ['record' => $this->stockOpname]));
    }
}
