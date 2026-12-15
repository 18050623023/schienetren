<?php

namespace App\Filament\Tenant\Resources\StockOpnames\Schemas;

use App\Models\Tenant\Product;
use App\Models\Tenant\ProductVariant;
use Closure;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Components\Repeater;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class StockOpnameForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Stock Opname Information'))
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        Forms\Components\Select::make('branch_id')
                            ->label('Branch')
                            ->relationship('branch', 'name', modifyQueryUsing: function ($query, $operation) {
                                if ($operation === 'create') {
                                    $query->whereDoesntHave('stockOpnames', fn ($q) => $q->where('type', 'initial'))
                                        ->whereDoesntHave('stocks', fn ($q) => $q->where('stock', '>', 0));
                                }
                            })
                            ->helperText(fn (string $operation) => $operation === 'create' ? __('Only new branches with 0 stock can be selected.') : null)
                            ->required(),
                        Forms\Components\Select::make('createdBy.name')
                            ->relationship('createdBy', 'name')
                            ->label('Created By')
                            ->default(Auth::user()->id)
                            ->disabled()
                            ->dehydrated(false),
                        Forms\Components\DatePicker::make('date')
                            ->label('Date')
                            ->default(now())
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->columnSpan(3),
                    ]),

                Section::make(__('Items'))
                    ->columnSpanFull()
                    ->description(__('Add products and their quantities. If a product uses serial numbers, the serial fields will appear.'))
                    ->schema([
                        Repeater::make('items')
                            ->label('Products')
                            ->required()
                            ->collapsible()
                            // ->createItemButtonLabel('Add product')
                            ->schema([
                                Forms\Components\Select::make('product_id')
                                    ->label('Product')
                                    ->options(Product::all()->where('type', 'product')->pluck('name', 'id')->toArray())
                                    ->searchable()
                                    ->reactive()
                                    // ->afterStateUpdated(fn (callable $set) => $set('product_variant_id', null))
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {

                                        if (! $state) {
                                            $set('product_variant_id', null);
                                            $set('serials', []);

                                            return;
                                        }

                                        $product = Product::find($state);

                                        if (! $product) {
                                            $set('product_variant_id', null);
                                            $set('serials', []);

                                            return;
                                        }

                                        // Jika product tidak punya variant → set otomatis variant pertama
                                        if (! $product->has_variant) {
                                            $firstVariant = ProductVariant::where('product_id', $product->id)->first();

                                            if ($firstVariant) {
                                                $set('product_variant_id', $firstVariant->id);
                                            } else {
                                                $set('product_variant_id', null);
                                            }
                                        } else {
                                            // Jika punya variant → kosongkan select
                                            $set('product_variant_id', null);
                                        }

                                        // Sinkronkan jumlah baris SN bila qty sudah diisi lebih dulu sebelum memilih produk ber-SN.
                                        static::syncSerialRows($set, $get, $product, $get('qty'));
                                    })
                                    ->required(),

                                Forms\Components\Select::make('product_variant_id')
                                    ->label('Product Variant')
                                    ->options(function (callable $get) {
                                        if (! $get('product_id')) {
                                            return [];
                                        }

                                        return ProductVariant::where('product_id', $get('product_id'))->pluck('sku', 'id');
                                    })
                                    ->disabled(fn ($get) => $get('product_id')
                                        && Product::find($get('product_id'))?->has_variant == 0
                                        && $get('product_variant_id')
                                    )
                                    ->dehydrated(fn ($get) => filled($get('product_variant_id')))
                                    ->searchable()
                                    ->rule(function ($get) {

                                        return function (string $attribute, $value, Closure $fail) use ($get) {

                                            $items = collect($get('../../items') ?? []);

                                            $duplicates = $items
                                                ->pluck('product_variant_id')
                                                ->filter()
                                                ->countBy()
                                                ->filter(fn ($count) => $count > 1);

                                            if ($duplicates->has($value)) {
                                                $fail(__('This variant is already selected in another row.'));
                                            }
                                        };
                                    })
                                    ->required(),

                                Forms\Components\TextInput::make('qty')
                                    ->label('Quantity')
                                    ->numeric()
                                    ->minValue(1)
                                    ->reactive()
                                    ->required()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        // auto-populate serial rows if product uses serial
                                        // this will set an array of serials based on qty while preserving typed values
                                        $productId = $get('product_id');
                                        if (! $productId) {
                                            return;
                                        }

                                        static::syncSerialRows($set, $get, Product::find($productId), $state);
                                    }),

                                Forms\Components\Textarea::make('note')
                                    ->label('Notes')
                                    ->rows(2),

                                Actions::make([
                                    Action::make('lihat_serials')
                                        ->label(__('View Serial Numbers'))
                                        ->icon('heroicon-o-list-bullet')
                                        ->button()
                                        ->visible(fn ($livewire, callable $get) => $livewire instanceof ViewRecord
                                            && count($get('serials') ?? []) > 0
                                        )
                                        ->modalContent(fn (callable $get) => view('filament.tenant.components.stock-opname-serial-modal', ['itemId' => $get('item_id')]))
                                        ->modalSubmitAction(false)
                                        ->modalCancelActionLabel(__('Close')),
                                ])->columnSpanFull(),

                                // Repeater untuk serial (jumlah baris dikunci mengikuti qty agar produk ber-SN tidak bisa disimpan tanpa SN)
                                Repeater::make('serials')
                                    ->label('Serial Numbers')
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->required(fn (callable $get): bool => (bool) ($get('product_id') && Product::find($get('product_id'))?->has_sn))
                                    ->rule(function (callable $get): Closure {
                                        return function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                            $productId = $get('product_id');
                                            if (! $productId || ! Product::find($productId)?->has_sn) {
                                                return;
                                            }

                                            $qty = (int) ($get('qty') ?? 0);
                                            $entered = collect(is_array($value) ? $value : [])
                                                ->map(fn ($row): string => trim((string) ($row['serial_number'] ?? '')))
                                                ->filter(fn (string $sn): bool => $sn !== '')
                                                ->count();

                                            if ($entered !== $qty) {
                                                $fail(__('Serial number count (:entered) must match quantity (:qty).', [
                                                    'entered' => $entered,
                                                    'qty' => $qty,
                                                ]));
                                            }
                                        };
                                    })
                                    ->columns(4)
                                    ->columnSpanFull()
                                    ->grid(['default' => 1, 'sm' => 2, 'lg' => 3])
                                    ->schema([
                                        Forms\Components\TextInput::make('serial_number')
                                            ->label('Serial')
                                            ->required()
                                            ->columnSpan(fn ($record, $livewire) => [
                                                'default' => 1,
                                                'lg' => ($record?->type == 'regular' && $livewire instanceof ViewRecord) ? 2 : 4,
                                            ])
                                            ->maxLength(255)
                                            ->rule(function ($get) {

                                                return function (string $attribute, $value, Closure $fail) use ($get) {

                                                    $items = collect($get('../../serials') ?? []);

                                                    $duplicates = $items
                                                        ->pluck('serial_number')
                                                        ->filter()
                                                        ->countBy()
                                                        ->filter(fn ($count) => $count > 1);

                                                    if ($duplicates->has($value)) {
                                                        $fail(__('This serial number is already entered in another row.'));
                                                    }
                                                };
                                            }),
                                        Forms\Components\Select::make('status')
                                            ->label('Status')
                                            ->disabled()
                                            ->visible(function ($record, $livewire) {
                                                // dd($record->type);
                                                if ($record?->type == 'regular' && $livewire instanceof ViewRecord) {
                                                    return true;
                                                }

                                                return false;
                                            })
                                                // fn ($record, $livewire) => /* dd($record) */ $livewire instanceof ViewRecord)
                                            ->options([
                                                'OK' => __('OK'),
                                                'LOST' => __('Lost'),
                                                'EXTRA' => __('Extra'),
                                            ]),

                                        Forms\Components\Textarea::make('note')
                                            ->label('Notes')
                                            ->rows(2)
                                            ->disabled()
                                            ->visible(function ($record, $livewire) {
                                                // dd($record->type);
                                                if ($record?->type == 'regular' && $livewire instanceof ViewRecord) {
                                                    return true;
                                                }

                                                return false;
                                            }),
                                    ])
                                    ->minItems(0)
                                    ->visible(function (callable $get, $livewire) {
                                        if ($livewire instanceof ViewRecord) {
                                            return false;
                                        }
                                        $productId = $get('product_id');
                                        if (! $productId) {
                                            return false;
                                        }
                                        $product = Product::find($productId);

                                        return $product?->has_sn ?? false;
                                    }),
                            ])
                            ->columns(2)
                            ->required(),
                    ]),
            ]);
    }

    /**
     * Sinkronkan jumlah baris repeater serial dengan qty produk ber-SN sambil mempertahankan nilai yang sudah diketik.
     */
    private static function syncSerialRows(callable $set, callable $get, ?Product $product, mixed $qty): void
    {
        if (! $product || ! $product->has_sn) {
            $set('serials', []);

            return;
        }

        $targetQty = max(0, (int) $qty);
        $existing = array_values(is_array($get('serials')) ? $get('serials') : []);
        $serials = [];

        for ($i = 0; $i < $targetQty; $i++) {
            $serials[] = ['serial_number' => (string) ($existing[$i]['serial_number'] ?? '')];
        }

        $set('serials', $serials);
    }
}
