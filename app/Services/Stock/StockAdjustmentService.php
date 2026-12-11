<?php

namespace App\Services\Stock;

use App\Models\Tenant\Branch;
use App\Models\Tenant\Product;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Exception;

class StockAdjustmentService
{
    public const ERR_SERIAL_SOLD = 4091;

    public const ERR_SERIAL_OTHER_BRANCH = 4092;

    /**
     * Lakukan penyesuaian stok manual untuk sebuah item produk di cabang tertentu.
     *
     * @param int $branchId
     * @param int $productId
     * @param int|null $variantId
     * @param string $direction ('in' | 'out')
     * @param int $quantity
     * @param string $reason
     * @param string|null $note
     * @param array $selectedSerialIds (ID ProductSerial untuk direction 'out')
     * @param array $newSerialNumbers (String serial_number baru untuk direction 'in')
     * @return Stock
     * @throws Exception
     */
    public function adjust(
        int $branchId,
        int $productId,
        ?int $variantId,
        string $direction,
        int $quantity,
        string $reason,
        ?string $note = null,
        array $selectedSerialIds = [],
        array $newSerialNumbers = [],
        string $sourceType = 'manual_adjustment',
        ?int $sourceId = null,
        ?string $notePrefix = null,
        bool $allowUsedReactivation = false,
        string $targetInStatus = 'available'
    ): Stock {
        if ($quantity <= 0) {
            throw new Exception('Kuantitas penyesuaian harus lebih dari 0.');
        }

        if (!in_array($direction, ['in', 'out'])) {
            throw new Exception('Tipe penyesuaian tidak valid (harus in atau out).');
        }

        $resolvedSourceId = $sourceId ?? Auth::id();
        if ($resolvedSourceId === null) {
            throw new Exception('Sumber pencatatan mutasi stok tidak tersedia.');
        }

        return DB::transaction(function () use (
            $branchId,
            $productId,
            $variantId,
            $direction,
            $quantity,
            $reason,
            $note,
            $selectedSerialIds,
            $newSerialNumbers,
            $sourceType,
            $resolvedSourceId,
            $notePrefix,
            $allowUsedReactivation,
            $targetInStatus
        ) {
            $product = Product::findOrFail($productId);

            // Jika variantId kosong, ambil varian pertama produk
            if (!$variantId) {
                $variantId = $product->variants()->first()?->id;
            }

            // 1. Ambil atau buat record Stock dengan lock
            $stock = Stock::firstOrCreate(
                [
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'product_variant_id' => $variantId,
                ],
                [
                    'stock' => 0,
                ]
            );

            // Lock row untuk mencegah race condition
            $stock = Stock::where('id', $stock->id)->lockForUpdate()->first();

            // 2. Validasi stok untuk direction 'out'
            if ($direction === 'out' && $stock->stock < $quantity) {
                throw new Exception(__('Insufficient stock for deduction. Current stock: :current, requested: :requested.', [
                    'current' => $stock->stock,
                    'requested' => $quantity,
                ]));
            }

            // 3. Validasi Serial Number jika produk memiliki SN
            $movementSerialIds = [];

            if ($product->has_sn) {
                if ($direction === 'out') {
                    $selectedCount = count($selectedSerialIds);
                    if ($selectedCount !== $quantity) {
                        throw new Exception(__('The number of selected serial numbers (:selected) must match the deduction quantity (:quantity).', [
                            'selected' => $selectedCount,
                            'quantity' => $quantity,
                        ]));
                    }

                    $serials = ProductSerial::whereIn('id', $selectedSerialIds)
                        ->where('branch_id', $branchId)
                        ->where('status', 'available')
                        ->get();

                    if ($serials->count() !== $quantity) {
                        throw new Exception(__('One or more selected serial numbers are invalid or not available in this branch.'));
                    }

                    // Pastikan status target selalu valid terhadap ENUM product_serials.status
                    // ('available', 'transfered', 'used', 'sold', 'damaged', 'lost', 'lost_in_transit').
                    $targetStatus = match ($reason) {
                        'Barang Rusak / Pecah', 'Kadaluarsa / Tidak Layak Jual' => 'damaged',
                        'Barang Hilang / Selisih', 'Koreksi Fisik Kurang' => 'lost',
                        'Pemakaian Internal Bengkel' => 'used',
                        default => 'damaged',
                    };

                    foreach ($serials as $serial) {
                        $serial->update(['status' => $targetStatus]);
                        $movementSerialIds[] = $serial->id;
                    }
                } elseif ($direction === 'in') {
                    $cleanSerials = array_values(array_filter(array_map('trim', $newSerialNumbers)));
                    $newCount = count($cleanSerials);

                    if ($newCount !== $quantity) {
                        throw new Exception(__('The number of entered serial numbers (:entered) must match the addition quantity (:quantity).', [
                            'entered' => $newCount,
                            'quantity' => $quantity,
                        ]));
                    }

                    // Cegah duplikasi nomor seri yang sama dalam satu pengajuan penyesuaian.
                    if (count(array_unique($cleanSerials)) !== $newCount) {
                        throw new Exception(__('Duplicate serial numbers were entered. Each serial number must be unique.'));
                    }

                    foreach ($cleanSerials as $sn) {
                        // Tolak jika SN sudah terdaftar pada varian produk lain (keunikan SN berlaku lintas produk/varian
                        // dalam 1 tenant agar scan barcode SN di POS tidak ambigu).
                        $usedByOtherVariant = ProductSerial::where('serial_number', $sn)
                            ->where('product_variant_id', '!=', $variantId)
                            ->lockForUpdate()
                            ->first();

                        if ($usedByOtherVariant) {
                            throw new Exception(__('Serial number ":sn" is already registered to another product variant.', [
                                'sn' => $sn,
                            ]));
                        }

                        // Tolak jika SN masih aktif ('available') di cabang lain agar perpindahan dilakukan lewat Stock Transfer.
                        $availableInOtherBranch = ProductSerial::with('branch')
                            ->where('serial_number', $sn)
                            ->where('product_variant_id', $variantId)
                            ->where('branch_id', '!=', $branchId)
                            ->where('status', 'available')
                            ->first();

                        if ($availableInOtherBranch) {
                            throw new Exception(__("Serial number ':sn' is currently available in branch ':branch'. Please use Stock Transfer instead.", [
                                'sn' => $sn,
                                'branch' => $availableInOtherBranch->branch?->name ?? '#'.$availableInOtherBranch->branch_id,
                            ]), self::ERR_SERIAL_OTHER_BRANCH);
                        }

                        // Prioritaskan cek SN pada cabang yang sama, lalu cek lintas cabang untuk status historis.
                        $existing = ProductSerial::where('serial_number', $sn)
                            ->where('product_variant_id', $variantId)
                            ->where('branch_id', $branchId)
                            ->first()
                            ?? ProductSerial::where('serial_number', $sn)
                                ->where('product_variant_id', $variantId)
                                ->first();

                        if ($existing) {
                            if ($existing->status === 'available') {
                                throw new Exception(__("Serial number ':sn' is already registered and available in this branch.", ['sn' => $sn]));
                            }

                            // SN yang sudah terjual tidak boleh direaktivasi lewat Stock Adjustment; pembatalan wajib lewat Sales History (Void).
                            if ($existing->status === 'sold') {
                                throw new Exception(__("Serial number ':sn' is already marked as sold and cannot be reactivated via Stock Adjustment. Please process POS cancellations/returns through Sales History (Void).", [
                                    'sn' => $sn,
                                ]), self::ERR_SERIAL_SOLD);
                            }

                            $allowedReactivationStatuses = $allowUsedReactivation
                                ? ['lost', 'damaged', 'used']
                                : ['lost', 'damaged'];

                            // Aturan bisnis: hanya status 'lost' dan 'damaged' di cabang yang sama yang boleh direaktivasi
                            // (mendukung SOP reversing entry damaged <-> lost serta barang ditemukan kembali).
                            // Status 'used' hanya boleh direaktivasi jika pemanggil mengizinkan ($allowUsedReactivation = true),
                            // sementara status historis lain ('transfered', 'lost_in_transit') tetap ditolak.
                            if (! in_array($existing->status, $allowedReactivationStatuses, true) || (int) $existing->branch_id !== $branchId) {
                                throw new Exception(__("Serial number ':sn' cannot be reactivated because its current status is ':status'.", [
                                    'sn' => $sn,
                                    'status' => $existing->status,
                                ]));
                            }

                            $existing->update([
                                'branch_id' => $branchId,
                                'status' => $targetInStatus,
                            ]);
                            $movementSerialIds[] = $existing->id;
                        } else {
                            $newSerial = ProductSerial::create([
                                'branch_id' => $branchId,
                                'product_variant_id' => $variantId,
                                'serial_number' => $sn,
                                'status' => 'available',
                            ]);
                            $movementSerialIds[] = $newSerial->id;
                        }
                    }
                }
            }

            // 4. Update Saldo Stok Fisik
            if ($direction === 'in') {
                $stock->stock += $quantity;
            } else {
                $stock->stock -= $quantity;
            }
            $stock->save();

            // 5. Catat Histori StockMovement (Kartu Stok)
            $formattedNote = ($notePrefix ?? '[Penyesuaian Manual] ') . $reason;
            if (!empty($note)) {
                $formattedNote .= ': ' . trim($note);
            }

            $movement = StockMovement::create([
                'branch_id' => $branchId,
                'product_id' => $productId,
                'product_variant_id' => $variantId,
                'direction' => $direction,
                'quantity' => $quantity,
                'note' => $formattedNote,
                'source_type' => $sourceType,
                'source_id' => $resolvedSourceId,
            ]);

            // Sync serial ke pivot table jika ada
            if (!empty($movementSerialIds)) {
                $movement->productSerials()->syncWithoutDetaching($movementSerialIds);
            }

            return $stock;
        });
    }
}
