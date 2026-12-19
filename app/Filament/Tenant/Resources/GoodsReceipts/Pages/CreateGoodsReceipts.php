<?php

namespace App\Filament\Tenant\Resources\GoodsReceipts\Pages;

use App\Filament\Tenant\Resources\GoodsReceipts\Actions\GoodsReceiptActionStatus;
use App\Filament\Tenant\Resources\GoodsReceipts\GoodsReceiptsResource;
use App\Models\Tenant\GoodsReceiptsItem;
use App\Models\Tenant\PurchaseOrder;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Vinkla\Hashids\Facades\Hashids;

class CreateGoodsReceipts extends CreateRecord
{
    protected static string $resource = GoodsReceiptsResource::class;

    /** @var array<int, array<string, mixed>> */
    protected array $draftItems = [];

    public function mount(): void
    {
        parent::mount();

        if (request()->has('poid')) {
            $decoded = Hashids::decode(request('poid'));
            $poId = $decoded[0] ?? null;

            if (! $poId) {
                abort(404);
            }

            $receivedQty = GoodsReceiptsItem::select(
                'purchase_order_item_id',
                DB::raw('SUM(qty_received) as total_received')
            )
                ->whereHas('goodsReceipt', function ($q) use ($poId) {
                    $q->where('purchase_order_id', $poId)->where('status', 'posted');
                })
                ->groupBy('purchase_order_item_id')
                ->pluck('total_received', 'purchase_order_item_id');

            $po = PurchaseOrder::with('items.product')->find($poId);
            $items = [];
            if ($po instanceof PurchaseOrder) {
                $items = $po->items->map(function ($item) use ($receivedQty) {
                    $qtyPo = $item->qty;
                    $qtyReceived = $receivedQty[$item->id] ?? 0;

                    $qtySisa = $qtyPo - $qtyReceived;

                    // skip kalau sudah habis
                    if ($qtySisa <= 0) {
                        return null;
                    }

                    return [
                        'purchase_order_item_id' => $item->id,
                        'product_variant_id' => $item->product_variant_id,
                        'product_id' => $item->product_id,
                        'has_sn' => (bool) $item->product?->has_sn,
                        'qty_received' => $qtySisa, // default isi sisa
                        'qty' => $qtySisa,
                        'serial_numbers_text' => '',
                    ];
                })
                    ->filter() // buang null
                    ->values()
                    ->toArray();
            }

            $this->form->fill([
                'purchase_order_id' => $poId,
                'purchase_order_id_display' => $poId,
                'created_by' => $po->created_by ?? '',
                'branch_id' => $po->branch_id ?? '',
                'supplier_id' => $po->supplier_id ?? '',
                'order_date' => $po->date ?? '',
                'order_notes' => $po->notes ?? '',
                'date' => now(),

                'items' => $items,
            ]);
        }
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->draftItems = array_values($data['items'] ?? []);

        try {
            GoodsReceiptActionStatus::validateDraftFormItems($this->draftItems, (int) ($data['purchase_order_id'] ?? 0));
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

    protected function afterCreate(): void
    {
        GoodsReceiptActionStatus::syncDraftItems($this->record, $this->draftItems);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
