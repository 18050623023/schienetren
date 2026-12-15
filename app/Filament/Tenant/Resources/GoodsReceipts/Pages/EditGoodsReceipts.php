<?php

namespace App\Filament\Tenant\Resources\GoodsReceipts\Pages;

use App\Filament\Tenant\Imports\GoodsReceiptSerialImporter;
use App\Filament\Tenant\Resources\GoodsReceipts\Actions\GoodsReceiptActionStatus;
use App\Filament\Tenant\Resources\GoodsReceipts\GoodsReceiptsResource;
use App\Models\Tenant\GoodsReceiptsItem;
use App\Models\Tenant\PurchaseOrder;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EditGoodsReceipts extends EditRecord
{
    protected static string $resource = GoodsReceiptsResource::class;

    /** @var array<int, array<string, mixed>> */
    protected array $draftItems = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        if ($this->record->status !== 'draft') {
            abort(403, __('Only draft Goods Receipts can be edited.'));
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            GoodsReceiptSerialImporter::makeAction($this->record),
            DeleteAction::make()
                ->visible(fn (): bool => $this->record->status === 'canceled'),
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

        $receivedQty = GoodsReceiptsItem::select(
            'purchase_order_item_id',
            DB::raw('SUM(qty_received) as total_received')
        )
            ->whereHas('goodsReceipt', function ($q) use ($data) {
                $q->where('purchase_order_id', $data['purchase_order_id'])->where('status', 'posted');
            })
            ->groupBy('purchase_order_item_id')
            ->pluck('total_received', 'purchase_order_item_id');

        $data['items'] = GoodsReceiptsItem::with(['purchaseOrderItem.product', 'serials'])
            ->where('goods_receipt_id', $this->record->id)
            ->get()
            ->map(function (GoodsReceiptsItem $item) use ($receivedQty): array {
                $poItem = $item->purchaseOrderItem;
                $remainingPo = max(1, (int) $poItem->qty - (int) ($receivedQty[$poItem->id] ?? 0));

                return [
                    'purchase_order_item_id' => $item->purchase_order_item_id,
                    'product_variant_id' => $poItem->product_variant_id,
                    'product_id' => $poItem->product_id,
                    'has_sn' => (bool) $poItem->product?->has_sn,
                    'qty_received' => $item->qty_received,
                    'qty' => $remainingPo,
                    'serial_numbers_text' => $item->serials->pluck('serial_number')->implode("\n"),
                ];
            })
            ->toArray();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record->status !== 'draft') {
            abort(403, __('Only draft Goods Receipts can be edited.'));
        }

        $this->draftItems = array_values($data['items'] ?? []);

        try {
            GoodsReceiptActionStatus::validateDraftFormItems($this->draftItems, (int) $this->record->purchase_order_id);
        } catch (RuntimeException $e) {
            Notification::make()
                ->title(__('Validation Failed'))
                ->body($e->getMessage())
                ->danger()
                ->send();

            throw new Halt;
        }

        unset($data['items']);

        return $data;
    }

    protected function afterSave(): void
    {
        GoodsReceiptActionStatus::syncDraftItems($this->record, $this->draftItems);
    }
}
