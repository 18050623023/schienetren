<?php

namespace App\Filament\Tenant\Imports;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Actions\TenantImportAction;
use App\Filament\Tenant\Resources\GoodsReceipts\Actions\GoodsReceiptActionStatus;
use App\Models\Tenant\GoodsReceiptItemSerial;
use App\Models\Tenant\GoodsReceipts;
use App\Models\Tenant\GoodsReceiptsItem;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\PurchaseOrderItem;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class GoodsReceiptSerialImporter extends TenantImporter
{
    protected static ?string $model = GoodsReceiptItemSerial::class;

    public static function makeAction(GoodsReceipts $record): TenantImportAction
    {
        return TenantImportAction::make('importGoodsReceiptSerials')
            ->importer(static::class)
            ->label(__('Import Serial Numbers (SN)'))
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->modalHeading(__('Import Serial Numbers (SN)'))
            ->lockedBranchId($record->purchaseOrder?->branch_id ? (int) $record->purchaseOrder->branch_id : null)
            ->extraOptions(fn(): array => [
                'goods_receipt_id' => (int) $record->id,
            ])
            ->visible(fn(): bool => $record->status === 'draft')
            ->authorize(fn(): bool => tenant()
                && tenant()->hasFeatureCode(TenantFeature::PURCHASE_ORDER)
                && $record->status === 'draft'
                && (bool) auth('tenant')->user()?->can('update', $record));
    }

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('sku')->requiredMapping()->examples(['IPH-15-BLK', 'IPH-15-BLK']),
            ImportColumn::make('serial_number')->requiredMapping()->examples(['SN-PO-0001', 'SN-PO-0002']),
            ImportColumn::make('note')->examples(['Box 1', 'Box 1']),
        ];
    }

    public static function getOptionsFormComponents(): array
    {
        return [];
    }

    public function __invoke(array $data): void
    {
        $this->assertTenantMatches();

        $row = $this->castMappedRow($data);
        foreach (['sku', 'serial_number', 'note'] as $field) {
            if (is_string($row[$field] ?? null)) {
                $row[$field] = trim($row[$field]);
                if ($row[$field] === '') {
                    $row[$field] = null;
                }
            }
        }

        Validator::validate($row, [
            'sku' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255',
            'note' => 'nullable|string|max:255',
        ]);

        // Setiap baris berjalan dalam savepoint agar 1 SN gagal tidak membatalkan SN valid lain.
        DB::transaction(fn() => $this->importSerialRow($row));
    }

    private function importSerialRow(array $row): void
    {
        if (! tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER)) {
            throw new RowImportFailedException(__('Purchase Order feature is not active on your subscription plan.'));
        }

        $goodsReceiptId = (int) ($this->options['goods_receipt_id'] ?? 0);
        $gr = GoodsReceipts::with('purchaseOrder')
            ->whereKey($goodsReceiptId)
            ->lockForUpdate()
            ->first();

        if (! $gr || ! $gr->purchaseOrder) {
            throw new RowImportFailedException(__('Target Goods Receipt was not found.'));
        }

        if ($gr->status !== 'draft') {
            throw new RowImportFailedException(__('Goods Receipt ":code" is no longer in draft status.', [
                'code' => $gr->code,
            ]));
        }

        if (Gate::forUser($this->import->user)->denies('update', $gr)) {
            throw new RowImportFailedException(__('You do not have permission to update this Goods Receipt.'));
        }

        $variant = ProductVariant::withTrashed()
            ->with(['product' => fn($query) => $query->withTrashed()])
            ->where('sku', $row['sku'])
            ->first();

        if (! $variant || $variant->trashed() || ! $variant->product || $variant->product->trashed()) {
            throw new RowImportFailedException(__('Active product SKU ":sku" was not found.', ['sku' => $row['sku']]));
        }

        $product = $variant->product;
        if ($product->type === 'service') {
            throw new RowImportFailedException(__('Service items do not track stock.'));
        }
        if (! $product->has_sn) {
            throw new RowImportFailedException(__('Only serialized products can be imported via Goods Receipt SN Import.'));
        }

        $poItems = PurchaseOrderItem::query()
            ->where('purchase_order_id', $gr->purchase_order_id)
            ->where('product_variant_id', $variant->id)
            ->orderBy('id')
            ->get();

        if ($poItems->isEmpty()) {
            throw new RowImportFailedException(__('SKU ":sku" is not listed on Purchase Order :po.', [
                'sku' => $row['sku'],
                'po' => $gr->purchaseOrder->code,
            ]));
        }

        $serialNumber = (string) $row['serial_number'];

        // Tolak duplikat SN lintas item dalam draft GR yang sama.
        $duplicateInDraft = GoodsReceiptItemSerial::query()
            ->whereHas('goodsReceiptItem', fn(Builder $q) => $q->where('goods_receipt_id', $gr->id))
            ->where('serial_number', $serialNumber)
            ->exists();

        if ($duplicateInDraft) {
            throw new RowImportFailedException(__('Serial number ":sn" is already listed in Goods Receipt ":code".', [
                'sn' => $serialNumber,
                'code' => $gr->code,
            ]));
        }

        // Validasi keunikan global SN di product_serials (satu pintu dengan form & posting GR).
        try {
            GoodsReceiptActionStatus::assertSerialAvailableForPurchase($serialNumber, (int) $variant->id, lock: true);
        } catch (RuntimeException $e) {
            throw new RowImportFailedException($e->getMessage());
        }

        // Pilih baris PO yang masih memiliki sisa kuota (mendukung PO dengan SKU yang sama di >1 baris).
        $targetPoItem = null;
        $targetGrItem = null;
        $totalRemaining = 0;

        foreach ($poItems as $poItem) {
            $realReceived = (int) GoodsReceiptsItem::query()
                ->where('purchase_order_item_id', $poItem->id)
                ->whereHas('goodsReceipt', fn(Builder $q) => $q->where('status', 'posted'))
                ->sum('qty_received');

            $existingGrItem = GoodsReceiptsItem::query()
                ->where('goods_receipt_id', $gr->id)
                ->where('purchase_order_item_id', $poItem->id)
                ->lockForUpdate()
                ->first();

            $currentSerialCount = $existingGrItem ? $existingGrItem->serials()->count() : 0;
            $remainingForPoLine = max(0, (int) $poItem->qty - $realReceived);
            $totalRemaining += $remainingForPoLine;

            if (($realReceived + $currentSerialCount + 1) <= (int) $poItem->qty) {
                $targetPoItem = $poItem;
                $targetGrItem = $existingGrItem;

                break;
            }
        }

        if (! $targetPoItem) {
            throw new RowImportFailedException(__('Importing serial ":sn" exceeds remaining Purchase Order quantity for SKU ":sku" (:remaining remaining).', [
                'sn' => $serialNumber,
                'sku' => $row['sku'],
                'remaining' => $totalRemaining,
            ]));
        }

        if (! $targetGrItem) {
            $targetGrItem = GoodsReceiptsItem::create([
                'goods_receipt_id' => $gr->id,
                'purchase_order_item_id' => $targetPoItem->id,
                'qty_received' => 0,
            ]);
        }

        GoodsReceiptItemSerial::create([
            'goods_receipt_item_id' => $targetGrItem->id,
            'serial_number' => $serialNumber,
            'note' => $row['note'] ?? null,
        ]);

        // Sinkronkan qty_received mengikuti total SN yang tercatat pada item draft GR (dibatasi sisa kuota PO).
        $targetGrItem->update([
            'qty_received' => $targetGrItem->serials()->count(),
        ]);
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = parent::getCompletedNotificationBody($import);

        if ($import->successful_rows > 0) {
            $body .= ' ' . __('Saved to Goods Receipt draft. Review and click Post / Confirm Receipt to update stock.');
        }

        return $body;
    }

    public function getJobMiddleware(): array
    {
        $tenantKey = (string) ($this->options['tenant_key'] ?? 'unknown');
        $grId = (string) ($this->options['goods_receipt_id'] ?? '0');

        return [(new WithoutOverlapping("goods-receipt-serial-import:{$tenantKey}:{$grId}"))->releaseAfter(5)->expireAfter(600)];
    }
}
