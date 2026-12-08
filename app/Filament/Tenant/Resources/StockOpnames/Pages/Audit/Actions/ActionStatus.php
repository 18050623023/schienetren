<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Pages\Audit\Actions;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\Sales\SaleResource;
use App\Filament\Tenant\Resources\StockTransfers\StockTransferResource;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\Sale;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use App\Models\Tenant\StockOpnameItem;
use App\Models\Tenant\StockTransfer;
use App\Services\Stock\StockAdjustmentService;
use App\Services\Stock\StockMovementService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ActionStatus
{
    public static function initialStockPost(StockOpname $opname): void
    {
        if ($opname->status !== 'draft') {
            abort(403, __('Stock opname has already been processed and cannot be posted.'));
        }

        if ($opname->type === 'regular') {
            abort_unless(tenant()->hasFeatureCode(TenantFeature::STOCK_OPNAME), 403, __('Stock Opname feature is not active on your subscription plan.'));
        }

        // Guard anti-posting dokumen kosong (misal semua item draft Initial Stock sudah dihapus).
        if (! $opname->items()->exists()) {
            Notification::make()
                ->title(__('Cannot post empty draft'))
                ->body(__('Please add at least one product item before posting.'))
                ->warning()
                ->send();

            throw new Halt;
        }

        // Tangkap RuntimeException dari validasi bisnis (misal SN EXTRA menabrak SN 'sold')
        // agar transaksi DB di-rollback bersih dan user menerima notifikasi error tanpa crash Livewire.
        try {
            DB::transaction(function () use ($opname) {
                $opname->loadMissing('items.product', 'items.productVariant', 'items.serials');

                foreach ($opname->items as $item) {
                    match ($opname->type) {
                        'initial' => static::postInitialItem($opname, $item),
                        'regular' => static::postAuditItem($opname, $item),
                        default => abort(403, __('Unknown opname type')),
                    };
                }

                $opname->update([
                    'status' => 'posted',
                    'posted_at' => now(),
                    'posted_by' => Filament::auth()->id(),
                ]);
            });
        } catch (RuntimeException $e) {
            $notification = Notification::make()
                ->title(__('Posting Stock Opname Failed'))
                ->body($e->getMessage())
                ->danger();

            $user = Filament::auth()->user();
            $activeBranchId = session('current_branch_id');
            $isSameBranch = ! $activeBranchId || (int) $activeBranchId === (int) $opname->branch_id;

            // Sertakan tombol pintasan langsung ke modul terkait jika role & cabang user memiliki akses.
            if (
                $e->getCode() === StockAdjustmentService::ERR_SERIAL_OTHER_BRANCH
                && StockTransferResource::canViewAny()
                && $user?->can('viewAny', StockTransfer::class)
            ) {
                $notification->actions([
                    Action::make('open_stock_transfer')
                        ->label(__('Open Stock Transfer'))
                        ->url(StockTransferResource::getUrl('index'))
                        ->button(),
                ]);
            } elseif (
                $e->getCode() === StockAdjustmentService::ERR_SERIAL_SOLD
                && $isSameBranch
                && SaleResource::canViewAny()
                && $user?->can('viewAny', Sale::class)
            ) {
                $notification->actions([
                    Action::make('open_sales_history')
                        ->label(__('Open Sales History (Void)'))
                        ->url(SaleResource::getUrl('index'))
                        ->button(),
                ]);
            }

            $notification->send();

            throw new Halt;
        }

        Notification::make()
            ->title(fn () => $opname->type === 'initial'
                ? __('Initial Stock posted, Stock Opname locked')
                : __('Audit Stock posted, Stock Opname locked')
            )
            ->success()
            ->send();
    }

    protected static function postInitialItem(StockOpname $opname, $item): void
    {
        // Guard akhir: pastikan produk ber-SN memiliki jumlah serial valid == actual_qty sebelum menyentuh saldo stocks.
        if ($item->product?->has_sn) {
            $serialNumbers = $item->serials
                ? $item->serials
                    ->pluck('serial_number')
                    ->map(fn ($sn): string => trim((string) $sn))
                    ->filter(fn (string $sn): bool => $sn !== '')
                    ->values()
                : collect();

            if ($serialNumbers->count() !== (int) $item->actual_qty) {
                $sku = $item->productVariant?->sku ?: ($item->product?->name ?? '#'.$item->product_id);

                throw new RuntimeException(__('Serialized product ":product" requires :qty serial number(s), but only :entered found in draft.', [
                    'product' => $sku,
                    'qty' => (int) $item->actual_qty,
                    'entered' => $serialNumbers->count(),
                ]));
            }

            if ($serialNumbers->unique()->count() !== $serialNumbers->count()) {
                throw new RuntimeException(__('Duplicate serial numbers were found in draft. Each serial number must be unique.'));
            }
        }

        $stock = Stock::firstOrCreate(
            [
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'branch_id' => $item->branch_id,
            ],
            [
                'stock' => 0,
            ]
        );

        $oldStockQty = $stock->stock;

        $stock->update([
            'stock' => $item->actual_qty,
        ]);

        $difference = $item->actual_qty - $oldStockQty;

        $serialIds = [];
        if ($item->serials) {
            foreach ($item->serials as $serial) {
                $sn = trim((string) $serial->serial_number);
                if ($sn === '') {
                    continue;
                }

                // Validasi dua lapis keunikan SN lintas produk/varian & cabang (selaras dengan POS & postAuditItem)
                // agar perubahan status SN setelah draft dibuat tetap tertangkap saat klik Post Initial Stock.
                $existingGlobal = ProductSerial::with('branch')
                    ->where('serial_number', $sn)
                    ->first();

                if ($existingGlobal) {
                    if ((int) $existingGlobal->product_variant_id !== (int) $item->product_variant_id) {
                        throw new RuntimeException(__('Serial number ":sn" is already registered to another product variant.', [
                            'sn' => $sn,
                        ]));
                    }

                    if ((int) $existingGlobal->branch_id !== (int) $item->branch_id && $existingGlobal->status === 'available') {
                        throw new RuntimeException(__("Serial number ':sn' is currently available in branch ':branch'. Please use Stock Transfer instead.", [
                            'sn' => $sn,
                            'branch' => $existingGlobal->branch?->name ?? '#'.$existingGlobal->branch_id,
                        ]), StockAdjustmentService::ERR_SERIAL_OTHER_BRANCH);
                    }

                    if ($existingGlobal->status === 'sold') {
                        throw new RuntimeException(__("Serial number ':sn' is already marked as sold and cannot be reactivated via Stock Opname. Please process POS cancellations/returns through Sales History (Void).", [
                            'sn' => $sn,
                        ]), StockAdjustmentService::ERR_SERIAL_SOLD);
                    }

                    if (in_array($existingGlobal->status, ['transfered', 'used', 'lost_in_transit'], true)) {
                        throw new RuntimeException(__('Serial number ":sn" has historical status ":status" and cannot be reactivated via Initial Stock.', [
                            'sn' => $sn,
                            'status' => $existingGlobal->status,
                        ]));
                    }
                }

                $productSerial = ProductSerial::updateOrCreate(
                    [
                        'branch_id' => $item->branch_id,
                        'product_variant_id' => $item->product_variant_id,
                        'serial_number' => $sn,
                    ],
                    [
                        'status' => 'available',
                    ]
                );

                if ($productSerial->status !== 'available') {
                    $productSerial->update([
                        'status' => 'available',
                    ]);
                }

                $serialIds[] = $productSerial->id;
            }
        }

        if ($difference !== 0) {
            StockMovementService::create(
                source: $opname,
                attributes: [
                    'branch_id' => $opname->branch_id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'direction' => $difference > 0 ? 'in' : 'out',
                    'quantity' => abs($difference),
                ],
                serialIds: $serialIds,
            );
        }
    }

    protected static function postAuditItem(StockOpname $opname, $item): void
    {
        $difference = $item->actual_qty - $item->system_qty;
        $lostSerialIds = [];
        $extraSerialIds = [];

        // Rekonsiliasi serial hanya dijalankan untuk produk ber-SN agar produk biasa tidak menyentuh product_serials.
        if ($item->product?->has_sn) {
            $nonLostSerials = $item->serials->where('status', '!=', 'LOST');
            $keptSerialIds = $nonLostSerials->pluck('product_serial_id')->filter()->all();
            $keptSerialNumbers = $nonLostSerials->pluck('serial_number')->filter()->all();

            // Kumpulkan dulu ID serial 'available' yang hilang (ditandai LOST atau tidak masuk daftar non-LOST)
            // sebelum diubah menjadi 'lost', agar tidak menyentuh SN 'sold' / 'transfered' dan akurat di kartu stok.
            $missingQuery = ProductSerial::where('branch_id', $opname->branch_id)
                ->where('product_variant_id', $item->product_variant_id)
                ->where('status', 'available')
                ->when(! empty($keptSerialIds), fn ($q) => $q->whereNotIn('id', $keptSerialIds))
                ->when(! empty($keptSerialNumbers), fn ($q) => $q->whereNotIn('serial_number', $keptSerialNumbers));

            $lostSerialIds = (clone $missingQuery)->pluck('id')->all();
            if (! empty($lostSerialIds)) {
                $missingQuery->update(['status' => 'lost']);
            }

            foreach ($item->serials as $serial) {
                $targetStatus = ($serial->status === 'LOST') ? 'lost' : 'available';

                // Aturan multi-cabang: tolak SN OK/EXTRA yang saat ini masih 'available' di cabang lain
                // dan arahkan staf memakai Stock Transfer agar 1 SN tidak aktif ganda di dua cabang.
                if ($targetStatus === 'available') {
                    $availableInOtherBranch = ProductSerial::with('branch')
                        ->where('product_variant_id', $item->product_variant_id)
                        ->where('serial_number', $serial->serial_number)
                        ->where('branch_id', '!=', $opname->branch_id)
                        ->where('status', 'available')
                        ->first();

                    if ($availableInOtherBranch) {
                        throw new RuntimeException(__("Serial number ':sn' is currently available in branch ':branch'. Please use Stock Transfer instead.", [
                            'sn' => $serial->serial_number,
                            'branch' => $availableInOtherBranch->branch?->name ?? '#'.$availableInOtherBranch->branch_id,
                        ]), StockAdjustmentService::ERR_SERIAL_OTHER_BRANCH);
                    }
                }

                $existing = ProductSerial::where('branch_id', $opname->branch_id)
                    ->where('product_variant_id', $item->product_variant_id)
                    ->where('serial_number', $serial->serial_number)
                    ->first();

                // Aturan bisnis: SN EXTRA boleh mengaktifkan kembali SN 'lost' (ditemukan di gudang),
                // tetapi dilarang menimpa SN historis seperti 'sold' / 'transfered' / 'used' / 'damaged' / 'lost_in_transit'.
                if ($existing && ! in_array($existing->status, ['available', 'lost'], true)) {
                    $code = $existing->status === 'sold' ? StockAdjustmentService::ERR_SERIAL_SOLD : 0;
                    $message = $existing->status === 'sold'
                        ? __("Serial number ':sn' is already marked as sold and cannot be reactivated via Stock Opname. Please process POS cancellations/returns through Sales History (Void).", [
                            'sn' => $serial->serial_number,
                        ])
                        : __('Serial number :sn cannot be reactivated because its current status is :status.', [
                            'sn' => $serial->serial_number,
                            'status' => $existing->status,
                        ]);

                    throw new RuntimeException($message, $code);
                }

                $wasNew = ! $existing;
                $previousStatus = $existing?->status;

                $productSerial = $existing ?? ProductSerial::create([
                    'branch_id' => $opname->branch_id,
                    'product_variant_id' => $item->product_variant_id,
                    'serial_number' => $serial->serial_number,
                    'status' => $targetStatus,
                ]);

                if ($productSerial->status !== $targetStatus) {
                    $productSerial->update([
                        'status' => $targetStatus,
                    ]);
                }

                // Hanya SN yang benar-benar baru masuk atau direaktivasi dari 'lost' yang dicatat ke mutasi IN.
                if ($targetStatus === 'available' && ($wasNew || $previousStatus === 'lost')) {
                    $extraSerialIds[] = $productSerial->id;
                }
            }

            // Aturan konsistensi kartu stok serial: catat mutasi OUT (khusus SN LOST) dan IN (khusus SN EXTRA)
            // secara terpisah walau selisih net = 0 (misal 1 hilang + 1 tambahan) agar jejak kedua SN tetap terekam.
            $lostSerialIds = array_values(array_unique($lostSerialIds));
            $extraSerialIds = array_values(array_unique($extraSerialIds));

            if (! empty($lostSerialIds)) {
                StockMovementService::create(
                    source: $opname,
                    attributes: [
                        'branch_id' => $opname->branch_id,
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'direction' => 'out',
                        'quantity' => count($lostSerialIds),
                    ],
                    serialIds: $lostSerialIds,
                );
            }

            if (! empty($extraSerialIds)) {
                StockMovementService::create(
                    source: $opname,
                    attributes: [
                        'branch_id' => $opname->branch_id,
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'direction' => 'in',
                        'quantity' => count($extraSerialIds),
                    ],
                    serialIds: $extraSerialIds,
                );
            }

            // Fallback konsistensi jika saldo stocks historis sempat tidak sinkron dengan jumlah SN,
            // sehingga tidak ada SN LOST/EXTRA tetapi tetap ada selisih kuantitas.
            if (empty($lostSerialIds) && empty($extraSerialIds) && $difference !== 0) {
                StockMovementService::create(
                    source: $opname,
                    attributes: [
                        'branch_id' => $opname->branch_id,
                        'product_id' => $item->product_id,
                        'product_variant_id' => $item->product_variant_id,
                        'direction' => $difference > 0 ? 'in' : 'out',
                        'quantity' => abs($difference),
                    ],
                );
            }
        } elseif ($difference !== 0) {
            // Buat movement jika terdapat perubahan jumlah stock untuk produk non-SN
            StockMovementService::create(
                source: $opname,
                attributes: [
                    'branch_id' => $opname->branch_id,
                    'product_id' => $item->product_id,
                    'product_variant_id' => $item->product_variant_id,
                    'direction' => $difference > 0 ? 'in' : 'out',
                    'quantity' => abs($difference),
                ],
            );
        }

        // if ($movement && $serialIds) {
        //     $movement->productSerials()
        //         ->syncWithoutDetaching($serialIds);
        // }

        // update stocks table menyesuaikan dengan opname
        $stock = Stock::firstOrCreate(
            [
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'branch_id' => $item->branch_id,
            ],
            [
                'stock' => 0,
            ]
        );

        $stock->update([
            'stock' => $item->actual_qty,
        ]);

        // $stock = Stock::where('product_id', $item->product_id)
        //             ->where('product_variant_id', $item->product_variant_id)
        //             ->where('branch_id', $item->branch_id)
        //             ->first();
        // if ($stock) {
        //     $stock->stock = $item['actual_qty'];
        //     $stock->save();
        // } else {
        //     Stock::create([
        //         'product_id' => $item['product_id'],
        //         'product_variant_id' => $item['product_variant_id'] ?? null,
        //         'branch_id' => $item['branch_id'],
        //         'stock' => $item['actual_qty'],
        //     ]);
        // }

    }

    public static function initialStockCancel(StockOpname $record): bool
    {
        DB::transaction(function () use ($record) {
            if ($record->status !== 'draft') {
                abort(403, __('Stock opname has already been processed and cannot be canceled.'));
            }

            if ($record->type !== 'initial') {
                abort(403, __('Not an initial stock record.'));
            }

            // Draft Initial Stock belum pernah menulis ke tabel stocks / product_serials.
            // Hapus item, serial draft, dan header secara permanen (forceDelete) agar tidak
            // menyisakan record trash kosong yang rawan di-restore dan menimbulkan duplikat initial stock.
            $record->items()->each(function (StockOpnameItem $item) {
                $item->serials()->delete();
                $item->delete();
            });
            $record->forceDelete();
        });

        Notification::make()
            ->title(__('Initial Stock draft canceled'))
            ->success()
            ->send();

        return true;
    }

    public static function stockAuditCancel(StockOpname $record): bool
    {
        DB::transaction(function () use ($record) {
            // Izinkan pembatalan baik saat audit masih berjalan (in_progress) maupun sudah selesai hitung (draft).
            if (! in_array($record->status, ['draft', 'in_progress'], true)) {
                abort(403, __('Stock opname has already been processed and cannot be canceled.'));
            }

            if ($record->type !== 'regular') {
                abort(403, __('Not a stock audit record.'));
            }

            abort_unless(tenant()->hasFeatureCode(TenantFeature::STOCK_OPNAME), 403, __('Stock Opname feature is not active on your subscription plan.'));

            $record->update([
                'status' => 'canceled',
                'cenceled_by' => Filament::auth()->id(),
                'cenceled_at' => now(),
            ]);
        });

        Notification::make()
            ->title(__('Stock Audit canceled'))
            ->success()
            ->send();

        return true;
    }
}
