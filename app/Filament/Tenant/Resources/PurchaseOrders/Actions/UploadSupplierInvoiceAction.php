<?php

namespace App\Filament\Tenant\Resources\PurchaseOrders\Actions;

use App\Models\Tenant\PurchaseOrder;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;

class UploadSupplierInvoiceAction
{
    /**
     * Configure action for table row or page header
     *
     * @param  mixed  $action
     * @return mixed
     */
    public static function configure($action)
    {
        return $action
            ->label(__('Upload / Replace Invoice'))
            ->icon('heroicon-o-document-arrow-up')
            ->color('gray')
            ->visible(fn (PurchaseOrder $record) => ! in_array($record->status, ['canceled']))
            ->modalHeading(__('Upload / Update Supplier Invoice'))
            ->modalDescription(fn (PurchaseOrder $record) => __('PO: :code — Supplier: :supplier', [
                'code' => $record->code,
                'supplier' => $record->supplier->name ?? __('Supplier'),
            ]))
            ->modalWidth('md')
            ->fillForm(fn (PurchaseOrder $record): array => [
                'attachment' => $record->attachment,
            ])
            ->schema([
                FileUpload::make('attachment')
                    ->label('Supplier Invoice Attachment')
                    ->disk('public')
                    ->directory('purchases/invoices')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                    ->maxSize(10240)
                    ->openable()
                    ->downloadable()
                    ->previewable()
                    ->required()
                    ->helperText(__('Format: JPG, PNG, WEBP, or PDF (Max 10MB)')),
            ])
            ->action(function (array $data, PurchaseOrder $record) {
                $record->update([
                    'attachment' => $data['attachment'],
                ]);

                Notification::make()
                    ->title(__('Supplier Invoice Saved Successfully'))
                    ->body(__('The invoice attachment for PO :code has been updated.', ['code' => $record->code]))
                    ->success()
                    ->send();
            });
    }
}
