<?php

namespace App\Filament\Tenant\Imports;

use App\Filament\Tenant\Actions\TenantImportAction;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\StockOpnameItem;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class InitialStockImporter extends TenantImporter
{
    protected static ?string $model = StockOpnameItem::class;

    public static function makeAction(?int $lockedBranchId = null): TenantImportAction
    {
        $action = TenantImportAction::make('importInitialStock')
            ->importer(static::class)
            ->label(__('Import Initial Stock (Non-SN)'))
            ->modalHeading(__('Import Initial Stock (Non-SN)'))
            ->authorize(fn (): bool => tenant() && auth('tenant')->user()?->canAny(['create:stock_opname', 'update:stock_opname']));

        if ($lockedBranchId !== null) {
            $action->lockedBranchId($lockedBranchId);
        }

        return $action;
    }

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('branch_code')->example('MAIN'),
            ImportColumn::make('sku')->requiredMapping()->example('KBL-001-1M'),
            ImportColumn::make('quantity')->requiredMapping()->example('25'),
            ImportColumn::make('note')->example('Stok awal gudang utama'),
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
        foreach (['branch_code', 'sku', 'note'] as $field) {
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
            'quantity' => 'required|integer|min:1',
            'note' => 'nullable|string|max:255',
        ]);

        // Setiap baris berjalan dalam savepoint agar kegagalan 1 baris tidak membatalkan baris valid lainnya.
        DB::transaction(fn () => $this->importInitialStockRow($row));
    }

    private function importInitialStockRow(array $row): void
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
        if ($product->has_sn) {
            throw new RowImportFailedException(__('Serialized products must be imported via Serial Number Import.'));
        }

        // Arahkan seluruh baris ke 1 dokumen Draft StockOpname (type = initial) per cabang
        // agar saldo aktif baru berubah satu pintu saat admin klik Post Initial Stock.
        $draft = $this->resolveOrCreateInitialDraft($branch);

        $alreadyInDraft = StockOpnameItem::where('stock_opname_id', $draft->id)
            ->where('product_variant_id', $variant->id)
            ->exists();

        if ($alreadyInDraft) {
            throw new RowImportFailedException(__('SKU ":sku" is already listed in Initial Stock draft :ref for branch ":branch".', [
                'sku' => $row['sku'],
                'ref' => $draft->reference,
                'branch' => $branch->code,
            ]));
        }

        // StockOpnameItem::booted() otomatis mengisi system_qty = 0 dan difference = actual_qty.
        StockOpnameItem::create([
            'stock_opname_id' => $draft->id,
            'branch_id' => $branch->id,
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'actual_qty' => (int) $row['quantity'],
            'note' => $row['note'] ?? null,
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
        // Serialize initial stock imports per tenant so concurrent uploads share the same single draft per branch.
        return [(new WithoutOverlapping('initial-stock-import:'.$this->options['tenant_key']))->releaseAfter(5)->expireAfter(600)];
    }
}
