<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions;

use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Forms\AuditProductForm;
use App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Support\AuditStockOpnameHelper;
use App\Models\Tenant\StockOpname;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

class AuditProductAction
{
    public static function make(
        int $branchId,
        ?StockOpname $stockOpname
    ): Action {
        return Action::make('audit')
            ->label(fn ($record) => AuditStockOpnameHelper::isAudited($record, $stockOpname) ? __('Edit') : __('Audit'))
            ->icon('heroicon-o-pencil')
            ->color(fn ($record) => AuditStockOpnameHelper::isAudited($record, $stockOpname) ? 'success' : 'primary')
            ->visible(fn () => $stockOpname?->status === 'in_progress'
            )

            ->modalHeading(fn ($record) => __('Audit Product :product', [
                'product' => trim(implode(' ', array_filter([$record->brand?->name, $record->name]))),
            ]))

            ->modalSubmitActionLabel(__('Save'))

            ->mountUsing(function ($form, $record) use ($branchId, $stockOpname) {

                // $branchId = session('current_branch_id');
                if (! $record || ! $branchId) {
                    return;
                }

                if (AuditStockOpnameHelper::isAudited($record, $stockOpname)) {
                    // dd(VariantLoader::edit($stockOpname, $record, $branchId));
                    $form->fill([
                        'action' => 'edit',
                        'items' => VariantLoader::edit($stockOpname, $record, $branchId),
                    ]);

                    return;
                }

                $form->fill([
                    'items' => VariantLoader::load($record, $branchId),
                ]);
            })

            ->form(fn ($record) => AuditProductForm::schema($record)
            )

            ->action(function ($record, array $data) use ($branchId, $stockOpname) {
                // dd($data);
                if (! $stockOpname) {
                    Notification::make()
                        ->title(__('Please start the audit first'))
                        ->success()
                        ->send();

                    return;
                }

                ActionSubmit::submit($data, $stockOpname, $branchId);

                // dd($data);
                Notification::make()
                    ->title(__('Product audit saved successfully'))
                    ->success()
                    ->send();
            });
    }
}
