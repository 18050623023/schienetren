<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Concerns;

use App\Enums\TenantFeature;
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

        $stock = Stock::where('branch_id', $this->branchId)->exists();
        $stockOpnameDb = StockOpname::where('branch_id', $this->branchId)->where('status', 'draft')->exists();

        if (! $this->stockOpname && $this->branchId && $stock && ! $stockOpnameDb) {
            $actions[] =
                Action::make('mulai_audit')
                    ->label(__('Start Audit'))
                    ->color('primary')
                    ->requiresConfirmation()
                    ->action(fn () => $this->startAudit())
                    ->modalHeading(__('Confirm Stock Opname'))
                    ->modalDescription(ModalDescriptions::mulaiAudit())
                    ->modalCancelActionLabel(__('Cancel'))
                    ->modalSubmitActionLabel(__('Confirm'));
        }

        if ($this->stockOpname?->status === 'in_progress') {
            $actions[] =
                Action::make('selesai_audit')
                    ->label(__('Finish Audit'))
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(fn () => $this->finishAudit())
                    ->modalHeading(__('Confirm Stock Opname'))
                    ->modalDescription(ModalDescriptions::selesaiAudit());
        }

        return $actions;
    }

    protected function startAudit(): void
    {
        abort_unless(tenant()->hasFeatureCode(TenantFeature::STOCK_OPNAME), 403, __('Stock Opname feature is not active.'));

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

        $this->stockOpname->update([
            'status' => 'draft',
            'created_at' => now(),
        ]);

        Notification::make()
            ->title(__('Audit finished and locked'))
            ->success()
            ->send();

        redirect(StockOpnameResource::getUrl('index', ['tab' => 'audit']));
    }
}
