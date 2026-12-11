<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions;


class VariantLoader
{
    public static function load($record, $branchId)
    {
        if (! $branchId) {
            return [];
        }

        // $back = $product->variants()
        return $record->variants()
        ->with(['productSerial' => function ($query) use ($branchId) {
            $query->where('branch_id', $branchId)
                ->where('status', 'available')
                ->orderBy('serial_number');
        }])
        ->get()
        ->map(function ($variant) use ($branchId, $record) {
            // Gunakan parameter $branchId (bukan session) agar tetap akurat di luar konteks request/session.
            $systemQty = (int) $variant->stocks->where('branch_id', $branchId)->sum('stock');

            // Petakan status serial 'available' dari product_serials ke 'OK' agar cocok dengan
            // ENUM stock_opname_item_serials (OK / LOST / EXTRA).
            $serials = $variant->productSerial->map(fn ($serial) => [
                'product_serial_id' => $serial->id,
                'serial_number' => $serial->serial_number,
                'status' => 'OK',
                'note' => null,
            ])->toArray();

            return [
                'product_id' => $variant->product_id,
                'product_variant_id' => $variant->id,
                'variant_name' => $variant->name,
                'system_qty' => $systemQty,
                // Untuk produk ber-SN, inisialisasi actual_qty & selisih langsung mengikuti daftar serial awal.
                'actual_qty' => $record->has_sn ? count($serials) : null,
                'difference' => $record->has_sn ? (count($serials) - $systemQty) : null,
                'serials' => $serials,
            ];
        })
        ->toArray();
    }

    public static function edit($stockOpname, $record, $branchId)
    {
        if (! $branchId) {
            return [];
        }
        // dd($stockOpname->items()->where('product_id', $record->id)->get());
        // $back = $product->variants()
        return $stockOpname->items()
        ->where('product_id', $record->id)
        ->where('branch_id', $branchId)
        ->with(['serials', 'productVariant'])
        ->get()
        ->map(function ($item) {
            return [
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'variant_name' => $item->productVariant?->name ?? $item->productVariant?->sku ?? '',
                'system_qty' => $item->system_qty,
                'actual_qty' => $item->actual_qty,
                'difference' => $item->difference,
                'note' => $item->note,
                'serials' => $item->serials
                    ->map(fn ($serial) => [
                        'product_serial_id' => $serial->product_serial_id,
                        'serial_number' => $serial->serial_number,
                        'status' => $serial->status,
                        'note' => $serial->note,
                    ])->toArray(),
            ];
        })
        ->toArray();
    }

}
