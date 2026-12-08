<?php

namespace App\Filament\Tenant\Imports;

use App\Filament\Tenant\Actions\TenantImportAction;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\StockOpnameItem;
use App\Models\Tenant\StockOpnameItemSerial;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InitialSerialImporter extends TenantImporter
{
    protected static ?string $model = StockOpnameItemSerial::class;

    public static function makeAction(?int $lockedBranchId = null): TenantImportAction
    {
        $action = TenantImportAction::make('importInitialSerials')
            ->importer(static::class)
            ->label(__('Import Serial Numbers (SN)'))
            ->modalHeading(__('Import Serial Numbers (SN)'))
            ->authorize(fn (): bool => tenant() && auth('tenant')->user()?->canAny(['create:stock_opname', 'update:stock_opname']));

        if ($lockedBranchId !== null) {
            $action->lockedBranchId($lockedBranchId);
        }

        return $action;
    }

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('branch_code')->examples(['MAIN', 'MAIN']),
            ImportColumn::make('sku')->requiredMapping()->examples(['IPH-15-BLK', 'IPH-15-BLK']),
            ImportColumn::make('serial_number')->requiredMapping()->examples(['SN-IPH15-0001', 'SN-IPH15-0002']),
            ImportColumn::make('note')->examples(['Unit display', 'Unit segel']),
        ];
    }

    public static function getOptionsFormComponents(): array
    {
        return [
            static::branchOptionFormComponent(),
        ];
    }

    public function __invoke(array $data): void
    {
        $this->assertTenantMatches();

        $row = $this->castMappedRow($data);
        foreach (['branch_code', 'sku', 'serial_number', 'note'] as $field) {
            if (is_string($row[$field] ?? null)) {
                $row[$field] = trim($row[$field]);
                if ($row[$field] === '') {
                    $row[$field] = null;
                }
            }
        }

        Validator::validate($row, [
            'branch_code' => 'nullable|string|max:255',
            'sku' => 'required|string|max:255',
            'serial_number' => 'required|string|max:255',
            'note' => 'nullable|string|max:255',
        ]);

        // Setiap baris berjalan dalam savepoint agar 1 SN gagal tidak membatalkan SN valid lain.
        DB::transaction(fn () => $this->importSerialRow($row));
    }

    private function importSerialRow(array $row): void
    {
        $branch = $this->resolveBranch($row['branch_code'] ?? null);

        $variant = ProductVariant::withTrashed()
            ->with(['product' => fn ($query) => $query->withTrashed()])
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
            throw new RowImportFailedException(__('Non-serialized products must be imported via Initial Stock (Non-SN) Import.'));
        }

        // Masuk ke dokumen Draft StockOpname (type = initial) yang sama dengan Tahap 2 agar
        // 1 klik Post Initial Stock langsung mengesahkan produk non-SN & ber-SN bersamaan.
        $draft = $this->resolveOrCreateInitialDraft($branch);
        $serialNumber = (string) $row['serial_number'];

        // Tolak duplikat SN lintas item/SKU dalam draft yang sama (selaras dengan validasi POS & RelationManager).
        $duplicateInDraft = StockOpnameItemSerial::query()
            ->whereHas('stockOpnameItem', fn (Builder $q) => $q->where('stock_opname_id', $draft->id))
            ->where('serial_number', $serialNumber)
            ->exists();

        if ($duplicateInDraft) {
            throw new RowImportFailedException(__('Serial number ":sn" is already listed in Initial Stock draft :ref.', [
                'sn' => $serialNumber,
                'ref' => $draft->reference,
            ]));
        }

        // Cek keunikan SN lintas produk/varian dalam 1 tenant agar barcode SN di POS tidak ambigu.
        $existingSerial = ProductSerial::with('branch')
            ->where('serial_number', $serialNumber)
            ->lockForUpdate()
            ->first();

        if ($existingSerial) {
            if ((int) $existingSerial->product_variant_id !== (int) $variant->id) {
                throw new RowImportFailedException(__('Serial number ":sn" is already registered to another product variant.', [
                    'sn' => $serialNumber,
                ]));
            }

            if ((int) $existingSerial->branch_id !== (int) $branch->id && $existingSerial->status === 'available') {
                throw new RowImportFailedException(__('Serial number ":sn" is currently available in branch ":branch". Please use Stock Transfer instead.', [
                    'sn' => $serialNumber,
                    'branch' => $existingSerial->branch?->name ?? '#'.$existingSerial->branch_id,
                ]));
            }

            if (in_array($existingSerial->status, ['sold', 'transfered', 'used', 'lost_in_transit'], true)) {
                throw new RowImportFailedException(__('Serial number ":sn" has historical status ":status" and cannot be reactivated via Initial Stock.', [
                    'sn' => $serialNumber,
                    'status' => $existingSerial->status,
                ]));
            }
        }

        // Agregasikan beberapa baris SN dari SKU yang sama ke 1 StockOpnameItem & sinkronkan actual_qty.
        $item = StockOpnameItem::query()
            ->where('stock_opname_id', $draft->id)
            ->where('product_variant_id', $variant->id)
            ->lockForUpdate()
            ->first();

        if (! $item) {
            $item = StockOpnameItem::create([
                'stock_opname_id' => $draft->id,
                'branch_id' => $branch->id,
                'product_id' => $product->id,
                'product_variant_id' => $variant->id,
                'actual_qty' => 0,
            ]);
        }

        StockOpnameItemSerial::create([
            'stock_opname_item_id' => $item->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'serial_number' => $serialNumber,
            'status' => 'EXTRA',
            'note' => $row['note'] ?? null,
        ]);

        $newQty = $item->serials()->count();
        $item->update([
            'actual_qty' => $newQty,
            'difference' => $newQty - (int) $item->system_qty,
        ]);
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = parent::getCompletedNotificationBody($import);

        if ($import->successful_rows > 0) {
            $body .= ' '.__('Saved to Initial Stock draft. Review and click Post Initial Stock to activate balance.');
        }

        return $body;
    }

    public function getJobMiddleware(): array
    {
        // Pakai lock key yang sama dengan InitialStockImporter agar unggahan paralel non-SN & SN
        // pada tenant yang sama berbagi 1 draft per cabang tanpa race condition.
        return [(new WithoutOverlapping('initial-stock-import:'.$this->options['tenant_key']))->releaseAfter(5)->expireAfter(600)];
    }
}
