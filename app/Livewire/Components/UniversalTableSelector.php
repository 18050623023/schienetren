<?php

namespace App\Livewire\Components;

use App\Models\Tenant\ProductSerial;
use App\Models\Tenant\ProductVariant;
use Filament\Actions\Action as ActionsAction;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Component;

class UniversalTableSelector extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable;

    public string $preset = '';
    public array $params = [];
    public string $statePath = '';
    public ?string $eventName = null;

    public function table(Table $table): Table
    {
        [$query, $columns] = $this->getPresetConfig($this->preset, $this->params);

        return $table
            ->query($query)
            ->columns($columns)
            ->actions([
                ActionsAction::make('select')
                    ->label('Pilih')
                    ->button()
                    ->action(fn (Model $record) => $this->selectRecord($record))
            ]);
    }

    protected function getPresetConfig(string $preset, array $params): array
    {
        $branchId = $params['branch_id'] ?? $params['branchId'] ?? null;
        $variantId = $params['variant_id'] ?? $params['variantId'] ?? null;
        $productId = $params['product_id'] ?? $params['productId'] ?? null;

        return match ($preset) {
            'product_variant' => [
                ProductVariant::query()
                    ->with(['product.brand', 'product.unit', 'stocks'])
                    ->whereHas('product', fn ($q) => $q->where('type', 'product'))
                    ->inStock($branchId),
                [
                    TextColumn::make('product.name')
                        ->label('Produk')
                        ->description(fn (ProductVariant $record) => $record->product?->brand?->name)
                        ->searchable(query: function (Builder $query, string $search): Builder {
                            return $query->whereHas('product', function ($q) use ($search) {
                                $q->where('name', 'like', "%{$search}%")
                                    ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$search}%"));
                            });
                        })
                        ->sortable(),

                    TextColumn::make('name')
                        ->label('Varian')
                        ->formatStateUsing(fn ($state, ProductVariant $record) => $record->name ?: ($record->product?->has_variant ? '-' : 'Default / Non-Varian'))
                        ->searchable(),

                    TextColumn::make('sku')
                        ->label('SKU')
                        ->searchable()
                        ->copyable(),

                    TextColumn::make('product.has_sn')
                        ->label('Tipe')
                        ->badge()
                        ->formatStateUsing(fn ($state) => $state ? 'Serial Number' : 'Non-SN')
                        ->color(fn ($state) => $state ? 'warning' : 'gray'),

                    TextColumn::make('stock')
                        ->label('Stok Cabang Asal')
                        ->state(fn (ProductVariant $record) => $record->getStock($branchId) . ' ' . ($record->product?->unit?->name ?? 'pcs'))
                        ->badge()
                        ->color('success'),
                ]
            ],

            'product_serial' => [
                ProductSerial::query()
                    ->where('status', 'available')
                    ->when($branchId, fn ($q, $b) => $q->where('branch_id', $b))
                    ->when($variantId, fn ($q, $v) => $q->where('product_variant_id', $v))
                    ->when(!$variantId && $productId, fn ($q) => 
                        $q->whereHas('productVariant', fn ($pv) => $pv->where('product_id', $productId))
                    ),
                [
                    TextColumn::make('serial_number')
                        ->label('Serial Number')
                        ->searchable()
                        ->sortable(),

                    TextColumn::make('productVariant.name')
                        ->label('Varian')
                        ->searchable(),

                    TextColumn::make('status')
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            'available' => 'success',
                            'sold' => 'danger',
                            'defective' => 'warning',
                            default => 'gray',
                        }),
                ]
            ],

            default => throw new \InvalidArgumentException("Preset table selector [{$preset}] tidak terdaftar."),
        };
    }

    protected function selectRecord(Model $record)
    {
        $event = $this->eventName ?: match ($this->preset) {
            'product_variant' => 'product-variant-selected',
            'product_serial' => 'record-selected',
            default => 'record-selected',
        };

        $this->dispatch(
            $event,
            recordId: $record->getKey(),
            statePath: $this->statePath
        );
    }

    public function render()
    {
        return view('livewire.components.base-modal-selector');
    }
}
