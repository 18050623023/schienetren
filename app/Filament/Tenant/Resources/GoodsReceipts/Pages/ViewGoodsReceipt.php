<?php

namespace App\Filament\Tenant\Resources\GoodsReceipts\Pages;

use App\Filament\Tenant\Imports\GoodsReceiptSerialImporter;
use App\Filament\Tenant\Resources\GoodsReceipts\Actions\GoodsReceiptActionStatus;
use App\Filament\Tenant\Resources\GoodsReceipts\GoodsReceiptsResource;
use App\Models\Tenant\GoodsReceipts;
use App\Models\Tenant\GoodsReceiptsItem;
use App\Models\Tenant\PurchaseOrder;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\HtmlString;

class ViewGoodsReceipt extends ViewRecord
{
    protected static string $resource = GoodsReceiptsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('post')
                ->label(__('Post / Confirm Receipt'))
                ->icon('heroicon-s-arrow-up-on-square-stack')
                ->color('success')
                ->visible(fn (): bool => $this->record->status === 'draft')
                ->requiresConfirmation()
                ->modalHeading(__('Post Goods Receipt'))
                ->modalDescription(fn () => new HtmlString(
                    __('Are you sure you want to post this Goods Receipt?').'<br>'.
                    __('The goods receipt cannot be modified after confirmation as it will affect stock. Please make sure all details are correct.')
                ))
                ->action(function (): void {
                    /** @var GoodsReceipts $record */
                    $record = $this->record;
                    GoodsReceiptActionStatus::confirmAction($record);
                    $this->record->refresh();
                    $this->fillForm();
                }),

            GoodsReceiptSerialImporter::makeAction($this->record),

            EditAction::make()
                ->visible(fn ($record): bool => $record->status === 'draft'),

            Action::make('cancel')
                ->label(__('Cancel'))
                ->icon('heroicon-s-arrow-down-on-square-stack')
                ->color('danger')
                ->visible(fn (): bool => $this->record->status === 'draft')
                ->requiresConfirmation()
                ->modalHeading(__('Cancel Goods Receipt'))
                ->modalDescription(fn () => new HtmlString(
                    __('Are you sure you want to cancel this Goods Receipt?').'<br>'.
                    __('The goods receipt cannot be modified after cancellation. Please make sure all details are correct.')
                ))
                ->action(function (): void {
                    /** @var GoodsReceipts $record */
                    $record = $this->record;
                    GoodsReceiptActionStatus::cancelAction($record);
                    $this->record->refresh();
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $po = PurchaseOrder::with('items')->find($data['purchase_order_id']);

        $data['purchase_order_id_display'] = $po?->id;
        $data['created_by'] = $po?->created_by;
        $data['supplier_id'] = $po?->supplier_id;
        $data['branch_id'] = $po?->branch_id;
        $data['order_date'] = $po?->date;
        $data['order_notes'] = $po?->notes;

        $data['items'] = GoodsReceiptsItem::with(['purchaseOrderItem.product', 'serials'])
            ->where('goods_receipt_id', $this->record->id)
            ->get()
            ->map(fn (GoodsReceiptsItem $item): array => [
                'purchase_order_item_id' => $item->purchase_order_item_id,
                'product_variant_id' => $item->purchaseOrderItem->product_variant_id,
                'product_id' => $item->purchaseOrderItem->product_id,
                'has_sn' => (bool) $item->purchaseOrderItem->product?->has_sn,
                'qty_received' => $item->qty_received,
                'qty' => $item->qty_received,
                'serial_numbers_text' => $item->serials->pluck('serial_number')->implode("\n"),
            ])
            ->toArray();

        return $data;
    }
}
