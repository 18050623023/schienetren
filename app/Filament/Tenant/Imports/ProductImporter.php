<?php

namespace App\Filament\Tenant\Imports;

use App\Models\Tenant\Brand;
use App\Models\Tenant\Category;
use App\Models\Tenant\Product;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Unit;
use Filament\Actions\Imports\ContentGenerators\CsvImportFailureContentGenerator;
use Filament\Actions\Imports\Downloaders\Contracts\Downloader;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\Checkbox;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use League\Csv\Writer;
use SplTempFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductImporter extends Importer
{
    protected static ?string $model = Product::class;

    protected static bool $shouldPreventFormulaInjection = true;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('product_code')->requiredMapping()->examples(['KBL-001', 'KBL-001']),
            ImportColumn::make('product_name')->requiredMapping()->examples(['Kabel USB C', 'Kabel USB C']),
            ImportColumn::make('type')->requiredMapping()->examples(['product', 'product']),
            ImportColumn::make('brand')->examples(['UGREEN', 'UGREEN']),
            ImportColumn::make('unit')->examples(['Pcs', 'Pcs']),
            ImportColumn::make('categories')->examples(['Aksesoris|Kabel', 'Aksesoris|Kabel']),
            ImportColumn::make('has_sn')->examples(['false', 'false']),
            ImportColumn::make('warranty_value')->examples(['12', '12']),
            ImportColumn::make('warranty_unit')->examples(['month', 'month']),
            ImportColumn::make('variant_name')->examples(['1 Meter', '2 Meter']),
            ImportColumn::make('sku')->requiredMapping()->examples(['KBL-001-1M', 'KBL-001-2M']),
            ImportColumn::make('purchase_price')->requiredMapping()->examples(['15000', '20000']),
            ImportColumn::make('sale_price')->requiredMapping()->examples(['25000', '35000']),
        ];
    }

    public static function getOptionsFormComponents(): array
    {
        return [
            Checkbox::make('create_missing_masters')
                ->label(__('Auto-create missing brands, units, and categories'))
                ->helperText(__('If unchecked, rows referencing missing master data will fail.'))
                ->default(false)
                ->visible(fn (): bool => (bool) auth('tenant')->user()?->canAny(['create:brand', 'create:unit', 'create:category'])),
        ];
    }

    public function __invoke(array $data): void
    {
        if (! tenant() || (string) tenant()->getTenantKey() !== ($this->options['tenant_key'] ?? null)) {
            throw new RowImportFailedException(__('Import tenant does not match.'));
        }

        $row = [];
        foreach ($this->getCachedColumns() as $column) {
            $name = $column->getName();
            $header = $this->columnMap[$name] ?? null;
            if (filled($header)) {
                $row[$name] = $column->castState($data[$header] ?? null);
            }
        }
        if (isset($row['has_sn'])) {
            $row['has_sn'] = strtolower($row['has_sn']);
        }
        Validator::validate($row, [
            'product_code' => 'required|string|max:255',
            'product_name' => 'required|string|max:255',
            'type' => 'required|in:product,service',
            'brand' => 'nullable|string|max:255|prohibited_if:type,service',
            'unit' => 'nullable|string|max:255|prohibited_if:type,service',
            'has_sn' => 'nullable|required_if:type,product|in:true,false',
            'sku' => 'required|string|max:255',
            'variant_name' => 'nullable|string|max:255',
            'purchase_price' => 'required|integer|min:0',
            'sale_price' => 'required|integer|min:0',
            'warranty_value' => 'nullable|required_with:warranty_unit|integer|between:0,65535',
            'warranty_unit' => 'nullable|required_with:warranty_value|in:day,month,year',
        ]);

        // Filament catches row failures inside its chunk transaction. Use a savepoint per row.
        DB::transaction(fn () => $this->saveCatalogRow($row));
    }

    private function saveCatalogRow(array $row): void
    {
        $product = Product::withTrashed()->lockForUpdate()->firstOrNew(['code' => $row['product_code']]);
        if ($product->trashed()) {
            throw new RowImportFailedException(__('Restore the deleted product before importing this code.'));
        }
        if (! $product->exists && ! ($limit = Product::checkProductLimit())->passed) {
            throw new RowImportFailedException($limit->message);
        }
        if (Gate::forUser($this->import->user)->denies($product->exists ? 'update' : 'create', $product->exists ? $product : Product::class)) {
            throw new RowImportFailedException(__('You do not have permission to import this product.'));
        }

        $variant = ProductVariant::withTrashed()->lockForUpdate()->firstOrNew(['sku' => $row['sku']]);
        if ($variant->trashed() || ($variant->exists && ! $variant->product()->is($product))) {
            throw new RowImportFailedException(__('The SKU is deleted or belongs to another product.'));
        }
        if (array_key_exists('variant_name', $row)) {
            $variant->name = $row['variant_name'];
        }
        if ($product->exists) {
            $siblings = $product->variants()->when($variant->exists, fn ($query) => $query->whereKeyNot($variant->id));
            if (filled($variant->name)) {
                $siblings->where(fn ($query) => $query->whereNull('name')->orWhere('name', ''));
            }
            if ($siblings->exists()) {
                throw new RowImportFailedException(__('A default variant must be the only variant of a product.'));
            }
        }

        $service = $row['type'] === 'service';
        $product->fill([
            'name' => $row['product_name'], 'type' => $row['type'],
            'has_sn' => ! $service && $row['has_sn'] === 'true',
            'has_variant' => filled($variant->name),
        ]);
        if ($service || array_key_exists('brand', $row)) {
            $product->brand_id = $this->masterId(Brand::forProduct(), $row['brand'] ?? null, 'brand', ['type' => 'product']);
        }
        if ($service || array_key_exists('unit', $row)) {
            $product->unit_id = $this->masterId(Unit::query(), $row['unit'] ?? null, 'unit');
        }
        if (array_key_exists('warranty_value', $row) || array_key_exists('warranty_unit', $row)) {
            $product->warranty_value = $row['warranty_value'] ?? null;
            $product->warranty_unit = $row['warranty_unit'] ?? null;
        }
        $product->save();
        $variant->fill(['purchase_price' => $row['purchase_price'], 'sale_price' => $row['sale_price']]);
        $product->variants()->save($variant);

        if (array_key_exists('categories', $row)) {
            $ids = [];
            foreach (array_unique(array_map('trim', explode('|', $row['categories'] ?? ''))) as $category) {
                if ($category !== '') {
                    $ids[] = $this->masterId(
                        $service ? Category::forService() : Category::forProduct(),
                        $category,
                        'categories',
                        ['type' => $service ? 'service' : 'product'],
                    );
                }
            }
            $product->categories()->sync(array_values(array_unique($ids)));
        }
    }

    private function masterId(Builder $query, ?string $name, string $column, array $createAttributes = []): ?int
    {
        $name = $name === null ? null : trim($name);
        if ($name === null || $name === '') {
            return null;
        }

        $lower = mb_strtolower($name);
        $ids = (clone $query)->whereRaw('LOWER(name) = ?', [$lower])->limit(2)->pluck('id');
        if ($ids->count() === 1) {
            return $ids->first();
        }
        if ($ids->count() > 1) {
            throw new RowImportFailedException(__('Ambiguous :column ":name": more than one active match exists.', compact('column', 'name')));
        }

        if (! ($this->options['create_missing_masters'] ?? false)) {
            throw new RowImportFailedException(__(':column ":name" was not found.', compact('column', 'name')));
        }

        $modelClass = $query->getModel()::class;
        $usesSoftDeletes = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true);
        $existingQuery = $usesSoftDeletes ? $modelClass::withTrashed() : $modelClass::query();
        if ($existing = $existingQuery->whereRaw('LOWER(name) = ?', [$lower])->first()) {
            if ($usesSoftDeletes && $existing->trashed()) {
                throw new RowImportFailedException(__(':column ":name" is deleted; restore it before importing.', compact('column', 'name')));
            }

            throw new RowImportFailedException(__(':column ":name" exists with another type and cannot be used here.', compact('column', 'name')));
        }

        if (Gate::forUser($this->import->user)->denies('create', $modelClass)) {
            throw new RowImportFailedException(__('You do not have permission to create :column ":name".', compact('column', 'name')));
        }

        return $modelClass::create(['name' => $name] + $createAttributes)->getKey();
    }

    public function getJobMiddleware(): array
    {
        // Serialize catalog imports per tenant so concurrent uploads share the same quota check.
        return [(new WithoutOverlapping('product-import:'.$this->options['tenant_key']))->releaseAfter(5)->expireAfter(600)];
    }

    public static function getFailedRowsDownloader(): Downloader
    {
        return new class implements Downloader
        {
            public function __invoke(Import $import): StreamedResponse
            {
                $csv = Writer::createFromFileObject(new SplTempFileObject)->setDelimiter(';');
                app(CsvImportFailureContentGenerator::class)($import, $csv);

                return response()->streamDownload(function () use ($csv): void {
                    foreach ($csv->chunk(1000) as $offset => $chunk) {
                        echo $chunk;
                        if ($offset % 1000) {
                            flush();
                        }
                    }
                }, __('filament-actions::import.failure_csv.file_name', [
                    'import_id' => $import->getKey(),
                    'csv_name' => (string) str($import->file_name)->beforeLast('.')->remove('.'),
                ]).'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            }
        };
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $failed = $import->getFailedRowsCount();
        $summary = __(':successful rows imported, :failed rows failed.', [
            'successful' => $import->successful_rows,
            'failed' => $failed,
        ]);

        if ($failed === 0) {
            return $summary;
        }

        $reasons = $import->failedRows()
            ->selectRaw('validation_error, COUNT(*) as total')
            ->groupBy('validation_error')
            ->orderByDesc('total')
            ->get();

        if ($reasons->isEmpty()) {
            return $summary;
        }

        $top = $reasons->take(3)
            ->map(fn ($row): string => ($row->validation_error ?: __('Unknown error'))." ({$row->total}x)")
            ->implode('; ');
        $more = $reasons->count() - 3;
        if ($more > 0) {
            $top .= ' '.__('(+:count more in failed CSV)', ['count' => $more]);
        }

        return $summary.' '.__('Reasons: :reasons', ['reasons' => $top]);
    }
}
