<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions;

use App\Models\Tenant\Product;
use App\Models\Tenant\StockOpnameItem;
use App\Models\Tenant\StockOpnameItemSerial;
use Illuminate\Support\Facades\DB;

class ActionSubmit
{
    public static function submit($data, $stockOpname, $branchId)
    {
        DB::transaction(function () use ($data, $stockOpname, $branchId) {
            // Preload produk sekaligus (hindari N+1) untuk membedakan perlakuan produk ber-SN vs non-SN.
            $items = $data['items'] ?? [];
            $products = Product::whereIn(
                'id',
                collect($items)->pluck('product_id')->filter()->unique()->all()
            )->get()->keyBy('id');

            foreach ($items as $item) {
                $product = $products->get($item['product_id']);
                $hasSn = (bool) $product?->has_sn;
                $systemQty = (int) ($item['system_qty'] ?? 0);

                if ($hasSn) {
                    $serials = collect($item['serials'] ?? [])
                        ->map(fn ($s) => [
                            'product_serial_id' => $s['product_serial_id'] ?? null,
                            'serial_number' => trim((string) ($s['serial_number'] ?? '')),
                            'status' => $s['status'] ?? 'EXTRA',
                            'note' => $s['note'] ?? null,
                        ])
                        ->filter(fn ($s) => $s['serial_number'] !== '')
                        ->values();

                    // Server-side truth: actual_qty produk ber-SN selalu dihitung dari serial non-LOST
                    $actualQty = $serials->where('status', '!=', 'LOST')->count();

                    $lostSerials = $serials
                        ->where('status', 'LOST')
                        ->values()
                        ->map(fn ($s) => [
                            'serial_number' => $s['serial_number'],
                            'note' => $s['note'],
                        ]);

                    $extraSerials = $serials
                        ->where('status', 'EXTRA')
                        ->values()
                        ->map(fn ($s) => [
                            'serial_number' => $s['serial_number'],
                            'note' => $s['note'],
                        ]);
                } else {
                    $serials = collect();
                    $actualQty = (int) ($item['actual_qty'] ?? 0);
                    $lostSerials = collect();
                    $extraSerials = collect();
                }

                $opnameItem = StockOpnameItem::updateOrCreate(
                    [
                        'stock_opname_id' => $stockOpname->id,
                        'branch_id' => $branchId,
                        'product_id' => $item['product_id'],
                        'product_variant_id' => $item['product_variant_id'],
                    ],
                    [
                        'system_qty' => $systemQty,
                        'actual_qty' => $actualQty,
                        'difference' => $actualQty - $systemQty,
                        'serials_missing' => $lostSerials->toArray(),
                        'serials_found' => $extraSerials->toArray(),
                        'note' => $item['note'] ?? null,
                    ]
                );

                // Produk non-SN tidak perlu menyinkronkan tabel stock_opname_item_serials.
                if (! $hasSn) {
                    continue;
                }

                // Hapus serial draft yang sudah dibuang dari form (gunakan when() agar aman saat list kosong).
                $incomingSerialNumbers = $serials->pluck('serial_number')->all();

                StockOpnameItemSerial::where('stock_opname_item_id', $opnameItem->id)
                    ->when(
                        ! empty($incomingSerialNumbers),
                        fn ($q) => $q->whereNotIn('serial_number', $incomingSerialNumbers)
                    )
                    ->delete();

                foreach ($serials as $serial) {
                    StockOpnameItemSerial::updateOrCreate(
                        [
                            'stock_opname_item_id' => $opnameItem->id,
                            'product_id' => $item['product_id'],
                            'product_variant_id' => $item['product_variant_id'],
                            'serial_number' => $serial['serial_number'],
                        ],
                        [
                            'product_serial_id' => $serial['product_serial_id'],
                            'status' => $serial['status'],
                            'note' => $serial['note'],
                        ]
                    );
                }
            }
        });
    }
}
