<?php

namespace App\Filament\Tenant\Resources\GoodsReceipts\Actions;

use App\Enums\TenantFeature;
use App\Models\Tenant\GoodsReceiptItemSerial;
use App\Models\Tenant\GoodsReceipts;
use App\Models\Tenant\GoodsReceiptsItem;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\PurchaseOrderItem;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockMovement;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class GoodsReceiptActionStatus
{
    /**
     * Validasi satu serial number terhadap tabel product_serials (satu pintu untuk form, importer, dan posting).
     * Penerimaan PO adalah barang baru dari supplier, sehingga SN yang sudah pernah tercatat di sistem
     * (dengan status apa pun) ditolak agar tidak terjadi duplikasi atau reaktivasi diam-diam.
     */
    public static function assertSerialAvailableForPurchase(string $sn, int $variantId, bool $lock = false): void
    {
        $query = ProductSerial::with('branch')->where('serial_number', $sn);
        if ($lock) {
            $query->lockForUpdate();
        }

        $existing = $query->first();
        if (! $existing) {
            return;
        }

        if ((int) $existing->product_variant_id !== $variantId) {
            throw new RuntimeException(__('Serial number ":sn" is already registered to another product variant.', [
                'sn' => $sn,
            ]));
        }

        if ($existing->status === 'available') {
            throw new RuntimeException(__('Serial number ":sn" is already registered and available in branch ":branch".', [
                'sn' => $sn,
                'branch' => $existing->branch?->name ?? '#'.$existing->branch_id,
            ]));
        }

        throw new RuntimeException(__('Serial number ":sn" is already registered with status ":status" and cannot be received again via Purchase Order.', [
            'sn' => $sn,
            'status' => $existing->status,
        ]));
    }

    /**
     * Validasi item & input serial number manual pada form Create/Edit Draft Goods Receipt.
     * Input SN boleh dikosongkan saat menyimpan Draft agar user bisa lanjut memakai Import SN massal;
     * namun jika diisi manual, jumlah dan keunikannya langsung divalidasi.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public static function validateDraftFormItems(array $items, int $purchaseOrderId): void
    {
        if ($items === []) {
            throw new RuntimeException(__('Cannot save a Goods Receipt with no items.'));
        }

        $poItems = PurchaseOrderItem::with(['product', 'productVariant'])
            ->where('purchase_order_id', $purchaseOrderId)
            ->get()
            ->keyBy('id');

        $seenSerials = [];

        foreach ($items as $item) {
            $poItemId = (int) ($item['purchase_order_item_id'] ?? 0);
            $poItem = $poItems->get($poItemId);
            if (! $poItem) {
                throw new RuntimeException(__('Selected Purchase Order item is invalid.'));
            }

            $qtyReceived = (int) ($item['qty_received'] ?? 0);
            if ($qtyReceived <= 0) {
                throw new RuntimeException(__('Received quantity must be greater than zero.'));
            }

            $realReceived = (int) GoodsReceiptsItem::query()
                ->where('purchase_order_item_id', $poItem->id)
                ->whereHas('goodsReceipt', fn ($q) => $q->where('status', 'posted'))
                ->sum('qty_received');

            if (($realReceived + $qtyReceived) > (int) $poItem->qty) {
                throw new RuntimeException(__('Received quantity exceeds PO quantity.'));
            }

            if (! $poItem->product?->has_sn) {
                continue;
            }

            $serials = GoodsReceiptItemSerial::parseSerialNumbers($item['serial_numbers_text'] ?? null);
            if ($serials === []) {
                // Izinkan Draft disimpan tanpa SN terlebih dahulu untuk skenario import SN massal CSV/XLSX.
                continue;
            }

            if (count($serials) !== $qtyReceived) {
                $sku = $poItem->productVariant?->sku ?: ($poItem->product?->name ?? '#'.$poItem->product_id);

                throw new RuntimeException(__('Serialized product ":product" requires :qty serial number(s), but :entered entered.', [
                    'product' => $sku,
                    'qty' => $qtyReceived,
                    'entered' => count($serials),
                ]));
            }

            foreach ($serials as $sn) {
                if (isset($seenSerials[$sn])) {
                    throw new RuntimeException(__('Duplicate serial number ":sn" found in this Goods Receipt.', [
                        'sn' => $sn,
                    ]));
                }
                $seenSerials[$sn] = true;

                static::assertSerialAvailableForPurchase($sn, (int) $poItem->product_variant_id);
            }
        }
    }

    /**
     * Sinkronkan item draft GR beserta daftar serial number manualnya (dipakai bersama oleh Create & Edit GR).
     * Mempertahankan kolom `note` pada serial eksisting yang tidak berubah agar hasil import tidak hilang saat edit.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public static function syncDraftItems(GoodsReceipts $gr, array $items): void
    {
        DB::transaction(function () use ($gr, $items): void {
            $poItems = PurchaseOrderItem::with('product')
                ->where('purchase_order_id', $gr->purchase_order_id)
                ->get()
                ->keyBy('id');

            $keptItemIds = [];

            foreach ($items as $item) {
                $poItemId = (int) ($item['purchase_order_item_id'] ?? 0);
                $poItem = $poItems->get($poItemId);
                if (! $poItem) {
                    continue;
                }

                $grItem = GoodsReceiptsItem::updateOrCreate(
                    [
                        'goods_receipt_id' => $gr->id,
                        'purchase_order_item_id' => $poItemId,
                    ],
                    [
                        'qty_received' => (int) ($item['qty_received'] ?? 0),
                    ]
                );

                $keptItemIds[] = $grItem->id;

                if ($poItem->product?->has_sn) {
                    $serials = GoodsReceiptItemSerial::parseSerialNumbers($item['serial_numbers_text'] ?? null);
                    $existingNotes = $grItem->serials()
                        ->pluck('note', 'serial_number')
                        ->all();

                    $grItem->serials()->delete();

                    foreach ($serials as $sn) {
                        $grItem->serials()->create([
                            'serial_number' => $sn,
                            'note' => $existingNotes[$sn] ?? null,
                        ]);
                    }
                }
            }

            // Hapus item draft yang dihilangkan user dari repeater pada halaman Edit.
            $gr->items()
                ->whereNotIn('id', $keptItemIds)
                ->get()
                ->each(fn (GoodsReceiptsItem $removed) => $removed->delete());
        });
    }

    public static function confirmAction(GoodsReceipts $gr): void
    {
        abort_unless(tenant()->hasFeatureCode(TenantFeature::PURCHASE_ORDER), 403, __('Purchase Order feature is not active on your subscription plan.'));

        // Tangkap RuntimeException dari validasi bisnis (SN kurang, duplikat, bentrok product_serials, dsb.)
        // agar transaksi di-rollback bersih dan user menerima notifikasi error tanpa crash Livewire.
        try {
            DB::transaction(function () use ($gr) {
                $lockedGr = GoodsReceipts::whereKey($gr->id)->lockForUpdate()->firstOrFail();

                if ($lockedGr->status !== 'draft') {
                    abort(403, __('Document has already been processed and cannot be posted.'));
                }

                $lockedGr->load([
                    'items.purchaseOrderItem.product',
                    'items.purchaseOrderItem.productVariant',
                    'items.serials',
                    'purchaseOrder.items',
                ]);

                if ($lockedGr->items->isEmpty()) {
                    throw new RuntimeException(__('Cannot post a Goods Receipt with no items.'));
                }

                $branchId = (int) $lockedGr->purchaseOrder->branch_id;
                $seenSerialsInGr = [];

                foreach ($lockedGr->items as $item) {
                    $poItem = $item->purchaseOrderItem;
                    $product = $poItem->product;
                    $variant = $poItem->productVariant;
                    $qtyReceived = (int) $item->qty_received;

                    if ($qtyReceived <= 0) {
                        throw new RuntimeException(__('Received quantity must be greater than zero.'));
                    }

                    // 🔍 validasi real received
                    $realReceived = (int) GoodsReceiptsItem::query()
                        ->where('purchase_order_item_id', $poItem->id)
                        ->whereHas('goodsReceipt', fn ($q) => $q->where('status', 'posted'))
                        ->sum('qty_received');

                    if (($realReceived + $qtyReceived) > (int) $poItem->qty) {
                        throw new RuntimeException(__('Received quantity exceeds PO quantity.'));
                    }

                    // 🔢 Validasi dua lapis & pencatatan ProductSerial untuk produk ber-SN
                    $serialIds = [];
                    if ($product?->has_sn) {
                        $draftSerials = $item->serials
                            ->filter(fn (GoodsReceiptItemSerial $s): bool => trim((string) $s->serial_number) !== '')
                            ->values();

                        if ($draftSerials->count() !== $qtyReceived) {
                            $sku = $variant?->sku ?: ($product->name ?? '#'.$poItem->product_id);

                            throw new RuntimeException(__('Serialized product ":product" requires :qty serial number(s), but only :entered found in draft.', [
                                'product' => $sku,
                                'qty' => $qtyReceived,
                                'entered' => $draftSerials->count(),
                            ]));
                        }

                        foreach ($draftSerials as $draftSerial) {
                            $sn = trim((string) $draftSerial->serial_number);

                            if (isset($seenSerialsInGr[$sn])) {
                                throw new RuntimeException(__('Duplicate serial number ":sn" found in this Goods Receipt.', [
                                    'sn' => $sn,
                                ]));
                            }
                            $seenSerialsInGr[$sn] = true;

                            static::assertSerialAvailableForPurchase($sn, (int) $poItem->product_variant_id, lock: true);

                            $productSerial = ProductSerial::create([
                                'branch_id' => $branchId,
                                'product_variant_id' => $poItem->product_variant_id,
                                'serial_number' => $sn,
                                'status' => 'available',
                            ]);

                            $draftSerial->update([
                                'product_serial_id' => $productSerial->id,
                            ]);

                            $serialIds[] = $productSerial->id;
                        }
                    }

                    // 💾 update PO item
                    $poItem->qty_received = $realReceived + $qtyReceived;
                    $poItem->qty_pending = $poItem->qty - $poItem->qty_received;
                    $poItem->save();

                    // 📦 STOCK MOVEMENT (WAJIB) + lampirkan pivot stock_movement_serials bila produk ber-SN
                    $movement = StockMovement::create([
                        'branch_id' => $branchId,
                        'product_id' => $poItem->product_id,
                        'product_variant_id' => $poItem->product_variant_id,
                        'direction' => 'in',
                        'quantity' => $qtyReceived,
                        'note' => 'GR #'.$lockedGr->code,
                        'source_type' => 'purchase',
                        'source_id' => $lockedGr->id,
                    ]);

                    if ($serialIds !== []) {
                        $movement->productSerials()->syncWithoutDetaching($serialIds);
                    }

                    // 📊 UPDATE STOCK (cache) dengan row lock untuk mencegah race condition
                    $stock = Stock::firstOrCreate(
                        [
                            'branch_id' => $branchId,
                            'product_id' => $poItem->product_id,
                            'product_variant_id' => $poItem->product_variant_id,
                        ],
                        [
                            'stock' => 0,
                        ]
                    );

                    $stock = Stock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
                    $stock->stock += $qtyReceived;
                    $stock->save();
                }

                $po = $lockedGr->purchaseOrder;

                // 🔄 update status PO
                $po->load('items');

                if ($po->items->every(fn ($i) => $i->qty_pending == 0)) {
                    $po->status = 'completed';
                } else {
                    $po->status = 'partially';
                }

                $po->save();

                // ✅ update GR
                $lockedGr->status = 'posted';
                $lockedGr->posted_at = now();
                $lockedGr->posted_by = Auth::id() ?? $lockedGr->received_by;
                $lockedGr->save();

                // Sinkronkan instance model pemanggil agar state UI/test langsung mencerminkan status terbaru.
                $gr->refresh();
            });
        } catch (HttpException $e) {
            throw $e;
        } catch (RuntimeException $e) {
            Notification::make()
                ->title(__('Posting Goods Receipt Failed'))
                ->body($e->getMessage())
                ->danger()
                ->send();

            throw new Halt;
        }

        Notification::make()
            ->title(__('Goods Receipt posted successfully'))
            ->success()
            ->send();
    }

    public static function cancelAction(GoodsReceipts $gr): void
    {
        abort_unless(tenant()->hasFeatureCode(TenantFeature::PURCHASE_ORDER), 403, __('Purchase Order feature is not active on your subscription plan.'));

        if ($gr->status !== 'draft') {
            abort(403, __('Document has already been processed and cannot be canceled.'));
        }

        $gr->status = 'canceled';
        $gr->canceled_at = now();
        $gr->canceled_by = Auth::id() ?? $gr->received_by;
        $gr->save();

        Notification::make()
            ->title(__('Goods Receipt status changed to CANCELED'))
            ->success()
            ->send();
    }
}
