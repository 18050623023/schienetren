<?php

namespace App\Filament\Tenant\Imports;

use App\Filament\Tenant\Actions\TenantImportAction;
use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use App\Services\Stock\StockAdjustmentService;
use Exception;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Forms\Components\Select;
use Illuminate\Database\QueryException;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use PDOException;

class StockAdjustmentSerialImporter extends TenantImporter
{
    public const DEFAULT_REASON = 'Koreksi Fisik Lebih';

    protected static ?string $model = ProductSerial::class;

    public static function makeAction(?int $lockedBranchId = null): TenantImportAction
    {
        $action = TenantImportAction::make('importStockAdjustmentSerials')
            ->importer(static::class)
            ->label(__('Import Stock In (SN)'))
            ->icon('heroicon-o-arrow-up-tray')
            ->color('gray')
            ->modalHeading(__('Import Stock In (SN)'))
            ->authorize(fn (): bool => tenant() && auth('tenant')->user()?->canAny(['create:stock', 'update:stock']));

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
            ImportColumn::make('serial_number')->requiredMapping()->examples(['SN-IPH15-0101', 'SN-IPH15-0102']),
            ImportColumn::make('reason')->examples(['', 'Pembelian Kas Eceran']),
            ImportColumn::make('note')->examples(['Stok tambahan gudang', 'Nota tunai #12']),
        ];
    }

    public static function getOptionsFormComponents(): array
    {
        return [
            static::branchOptionFormComponent(),
            Select::make('default_reason')
                ->label(__('Default Adjustment Reason'))
                ->options([
                    'Pembelian Kas Eceran' => __('Retail Cash Purchase'),
                    'Koreksi Fisik Lebih' => __('Physical Count Surplus'),
                    'Barang Ditemukan Kembali' => __('Recovered Goods'),
                    'Retur Pelanggan Manual' => __('Manual Customer Return'),
                    'Lainnya' => __('Other'),
                ])
                ->default(self::DEFAULT_REASON)
                ->required()
                ->helperText(__('Used automatically when the reason column in the file is left empty.')),
        ];
    }

    public function __invoke(array $data): void
    {
        $this->assertTenantMatches();

        $row = $this->castMappedRow($data);
        foreach (['branch_code', 'sku', 'serial_number', 'reason', 'note'] as $field) {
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
            'reason' => 'nullable|string|max:255',
            'note' => 'nullable|string|max:255',
        ]);

        // Setiap baris berjalan dalam savepoint agar 1 SN gagal tidak membatalkan SN valid lain.
        DB::transaction(fn () => $this->importSerialRow($row));
    }

    private function importSerialRow(array $row): void
    {
        $branch = $this->resolveBranch($row['branch_code'] ?? null);

        // Guard pemisah tegas dengan alur Initial Stock: cabang dengan draft initial aktif atau
        // cabang baru (belum pernah post initial & stok masih 0) wajib memakai Initial Serial Import.
        $hasActiveInitialDraft = StockOpname::where('branch_id', $branch->id)
            ->where('type', 'initial')
            ->where('status', 'draft')
            ->exists();

        if ($hasActiveInitialDraft) {
            throw new RowImportFailedException(__('Branch ":branch" has an unposted Initial Stock draft. Please use Initial Serial Import or post the draft first.', [
                'branch' => $branch->code,
            ]));
        }

        $hasPostedInitial = StockOpname::where('branch_id', $branch->id)
            ->where('type', 'initial')
            ->where('status', 'posted')
            ->exists();

        $hasActiveStock = Stock::where('branch_id', $branch->id)
            ->where('stock', '>', 0)
            ->exists();

        if (! $hasPostedInitial && ! $hasActiveStock) {
            throw new RowImportFailedException(__('Branch ":branch" has not completed Initial Stock setup yet. Please use Initial Serial Import instead.', [
                'branch' => $branch->code,
            ]));
        }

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
            throw new RowImportFailedException(__('Only serialized products can be imported via Import Stock In (SN).'));
        }

        // Validasi RBAC terhadap StockPolicy sesuai apakah record Stock (cabang, varian) sudah ada atau baru.
        $existingStock = Stock::where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->where('product_variant_id', $variant->id)
            ->first();

        if ($existingStock) {
            if (Gate::forUser($this->import->user)->denies('update', $existingStock)) {
                throw new RowImportFailedException(__('You do not have permission to update stock balance.'));
            }
        } elseif (Gate::forUser($this->import->user)->denies('create', Stock::class)) {
            throw new RowImportFailedException(__('You do not have permission to create stock balance.'));
        }

        $defaultReason = trim((string) ($this->options['default_reason'] ?? ''));
        $reason = $row['reason'] ?? ($defaultReason !== '' ? $defaultReason : self::DEFAULT_REASON);

        // Gunakan StockAdjustmentService (direction = 'in', sourceType = 'manual_adjustment') agar
        // seluruh proteksi SN, saldo fisik, kartu stok, dan pivot stock_movement_serials tetap satu pintu.
        try {
            app(StockAdjustmentService::class)->adjust(
                branchId: (int) $branch->id,
                productId: (int) $product->id,
                variantId: (int) $variant->id,
                direction: 'in',
                quantity: 1,
                reason: $reason,
                note: $row['note'] ?? null,
                newSerialNumbers: [(string) $row['serial_number']],
                sourceType: 'manual_adjustment',
                sourceId: $this->import->user_id,
                notePrefix: '['.__('Import Stock In (SN)').'] ',
            );
        } catch (QueryException|PDOException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new RowImportFailedException($e->getMessage());
        }
    }

    public function getJobMiddleware(): array
    {
        return [(new WithoutOverlapping('stock-adjustment-serial-import:'.$this->options['tenant_key']))->releaseAfter(5)->expireAfter(600)];
    }
}
