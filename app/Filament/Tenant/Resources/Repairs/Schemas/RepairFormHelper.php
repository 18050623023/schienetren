<?php

namespace App\Filament\Tenant\Resources\Repairs\Schemas;

use App\Enums\Color;
use App\Models\Tenant\ChecklistTemplate;
use App\Models\Tenant\ProductVariant;
use App\Models\Tenant\Repair;
use App\Services\DatabaseService;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use YousefAman\ModalRepeater\Column;
use YousefAman\ModalRepeater\ModalRepeater;

class RepairFormHelper
{
    // public static function deviceForm(Repair $repair): array
    public static function deviceForm(?Get $parentGet = null): array
    {
        return [
            Grid::make(3)
                ->live()
                ->columnSpan(function (Get $get) use ($parentGet) {
                    return ($parentGet ? $parentGet('add_items') : $get('../../add_items')) ? 3 : 5;
                })
                ->schema([
                    Select::make('device_type_id')
                        ->relationship('deviceType', 'name')
                        ->live()
                        ->required()
                        ->afterStateUpdated(function ($state, Set $set) {
                            $set(
                                'checklist',
                                ChecklistTemplate::query()
                                    ->where('device_type_id', $state)
                                    ->where('is_active', true)
                                    ->get()
                                    ->map(fn ($template) => [
                                        'checklist_template_id' => $template->id,
                                        'name' => $template->name,
                                        'status' => null,
                                        'note' => null,
                                    ])
                                    ->toArray()
                            );
                        }),
                    Select::make('brand_id')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->relationship(
                            'brand',
                            'name',
                            modifyQueryUsing: fn ($query) => $query->forDevice(),
                        )
                        ->createOptionForm([
                            Grid::make()
                                ->columns(3)
                                ->schema([

                                    TextInput::make('name')
                                        ->required()
                                        ->label('Brand Name'),
                                    Select::make('type')
                                        ->options(
                                            app(DatabaseService::class)->getEnumValues('brands', 'type')
                                        ),
                                    Textarea::make('description'),
                                ]),
                        ]),
                    TextInput::make('color')
                        ->label('Warna')
                        ->required()
                        ->autocomplete('off')
                        ->datalist(
                            collect(Color::cases())
                                ->reject(fn ($color) => $color === Color::Custom)
                                ->map(fn ($color) => $color->label())
                                ->values()
                                ->toArray()
                        ),
                    TextInput::make('model')
                        ->required(),
                    TextInput::make('serial_number')
                    // ->required()
                    ,
                    TextInput::make('imei'),
                    Grid::make()
                        ->columns(2)
                        ->columnSpanFull()
                        ->schema([
                            Textarea::make('problems'),
                            Textarea::make('diagnosis'),
                        ]),
                    Grid::make()
                        ->columns(2)
                        ->columnSpanFull()
                        ->schema([
                            Textarea::make('accessories')
                                ->label('Kelengkapan bawaan'),
                            Textarea::make('notes'),
                        ]),

                    Repeater::make('checklist')
                        ->columnSpanFull()
                        ->columns(3)
                        // ->addable(false)
                        // ->deletable(false)
                        // ->reorderable(false)
                        ->label('Checklist Pemeriksaan')
                        ->schema([
                            Hidden::make('checklist_template_id'),

                            TextInput::make('name')
                                ->label('Item')
                                ->dehydrated(),

                            Select::make('status')
                                ->options([
                                    'normal' => 'Normal',
                                    'damaged' => 'Rusak',
                                    'missing' => 'Tidak Ada',
                                ])
                                ->required(),

                            Textarea::make('note')
                                ->label('Catatan'),
                        ]),
                ]),
            Grid::make()
                ->columnSpan(function (Get $get) use ($parentGet) {
                    return ($parentGet ? $parentGet('add_items') : $get('../../add_items')) ? 2 : 1;
                })
                ->columns(2)
                ->visible(function (Get $get) use ($parentGet) {
                    return (bool) ($parentGet ? $parentGet('add_items') : $get('../../add_items'));
                })
                ->schema([

                    // ModalRepeater::make('repair_items')
                    //     ->live()
                    //     ->addActionLabel('Tambah Items')
                    //     ->columnSpan(2)
                    //     ->relationship('repairItems')
                    //     ->tableColumns([
                    //         Column::make('deviceType.name')->label('Name'),
                    //         Column::make('brand.name')->label('Brand'),
                    //         Column::make('model'),
                    //         Column::make('color'),

                    //     ])
                    //     ->schema([
                    //         Select::make('product_type')
                    //             ->live()
                    //             ->preload()
                    //             ->required()
                    //             ->searchable()
                    //             ->options(app(DatabaseService::class)->getEnumValues('products', 'type'))
                    //             // ->afterStateUpdated(function ($state, Set $set) {

                    //             // })
                    //             ,
                    //         Select::make('product_variant_id')
                    //             ->live()
                    //             ->preload()
                    //             ->required()
                    //             ->searchable()
                    //             ->getSearchResultsUsing(function (string $search, Get $get): array {
                    //                 $productType = $get('product_type');

                    //                 if (! $productType) {
                    //                     return [];
                    //                 }

                    //                 return ProductVariant::query()
                    //                     ->where(function (Builder $query) use ($search) {
                    //                         $query
                    //                             ->where('name', 'like', "%{$search}%")
                    //                             ->orWhereHas('product', function (Builder $query) use ($search) {
                    //                                 $query
                    //                                     ->where('name', 'like', "%{$search}%")
                    //                                     ->orWhereHas('brand', function (Builder $query) use ($search) {
                    //                                         $query->where('name', 'like', "%{$search}%");
                    //                                     });
                    //                             });
                    //                     })
                    //                     ->whereHas('product', function (Builder $query) use ($productType) {
                    //                         $query->where('type', $productType);
                    //                     })
                    //                     ->with(['product.brand'])
                    //                     ->limit(50)
                    //                     ->get()
                    //                     ->mapWithKeys(fn (ProductVariant $variant) => [
                    //                         $variant->id => sprintf(
                    //                             '%s %s %s',
                    //                             $variant->product->brand->name,
                    //                             $variant->product->name,
                    //                             $variant->name,
                    //                         ),
                    //                     ])
                    //                     ->toArray();
                    //             })
                    //             ->getOptionLabelUsing(function ($value): ?string {
                    //                 if (! $value) {
                    //                     return null;
                    //                 }

                    //                 $variant = ProductVariant::with(['product.brand'])->find($value);

                    //                 return $variant
                    //                     ? "{$variant->product->brand->name} {$variant->product->name} {$variant->name}"
                    //                     : null;
                    //             }),
                    //     ])

                    Repeater::make('repair_items')
                        // ->relationship('repairItems')
                        ->table([
                            TableColumn::make('Type'),
                            TableColumn::make('Variant Name'),
                            TableColumn::make('Quantity'),
                            TableColumn::make('Price'),
                        ])
                        ->schema([
                            TextInput::make('product_type'),
                            TextInput::make('product_variant_id'),
                            TextInput::make('quantity'),
                            TextInput::make('price'),
                        ])

                    // Repeater::make('repair_items')
                    //     // ->live()
                    //     ->relationship('repairItems')
                    //     ->columnSpan(2)
                    //     ->table([
                    //         TableColumn::make('Type'),
                    //         TableColumn::make('Variant Name'),
                    //         TableColumn::make('Quantity'),
                    //         TableColumn::make('Price'),
                    //     ])
                    //     ->compact()
                    //     ->schema([
                    //         Select::make('product_type')
                    //             ->live()
                    //             ->preload()
                    //             ->required()
                    //             ->searchable()
                    //             ->dehydrated(false)
                    //             ->options(app(DatabaseService::class)->getEnumValues('products', 'type')),
                    //         Select::make('product_variant_id')
                    //             ->live()
                    //             ->preload()
                    //             ->required()
                    //             ->searchable()
                    //             ->getSearchResultsUsing(function (string $search, Get $get): array {
                    //                 $productType = $get('product_type');

                    //                 if (! $productType) {
                    //                     return [];
                    //                 }

                    //                 return ProductVariant::query()
                    //                     ->where(function (Builder $query) use ($search) {
                    //                         $query
                    //                             ->where('name', 'like', "%{$search}%")
                    //                             ->orWhereHas('product', function (Builder $query) use ($search) {
                    //                                 $query
                    //                                     ->where('name', 'like', "%{$search}%")
                    //                                     ->orWhereHas('brand', function (Builder $query) use ($search) {
                    //                                         $query->where('name', 'like', "%{$search}%");
                    //                                     });
                    //                             });
                    //                     })
                    //                     ->whereHas('product', function (Builder $query) use ($productType) {
                    //                         $query->where('type', $productType);
                    //                     })
                    //                     ->with(['product.brand'])
                    //                     ->limit(50)
                    //                     ->get()
                    //                     ->mapWithKeys(fn (ProductVariant $variant) => [
                    //                         $variant->id => sprintf(
                    //                             '%s %s %s',
                    //                             $variant->product->brand->name,
                    //                             $variant->product->name,
                    //                             $variant->name,
                    //                         ),
                    //                     ])
                    //                     ->toArray();
                    //             })
                    //             ->getOptionLabelUsing(function ($value): ?string {
                    //                 if (! $value) {
                    //                     return null;
                    //                 }

                    //                 $variant = ProductVariant::with(['product.brand'])->find($value);

                    //                 return $variant
                    //                     ? "{$variant->product->brand->name} {$variant->product->name} {$variant->name}"
                    //                     : null;
                    //             }),
                    //         TextInput::make('quantity')
                    //             // ->required()
                    //             ->numeric(),
                    //         TextInput::make('price')
                    //             // ->required()
                    //             ->numeric()
                    //             ->disabled(),
                    //     ]),
                ]),
        ];
    }

    // protected static function loadSystemSerials(Product $product): array
    // {
    //     $branchId = session('current_branch_id');

    //     if (! $branchId) {
    //         return [];
    //     }

    //     // $back = $product->variants()
    //     return $product->variants()
    //     ->with(['product_serial' => function ($query) use ($branchId) {
    //         $query->where('branch_id', $branchId)
    //               ->where('status', 'available')
    //               ->orderBy('serial_number');
    //     }])
    //     ->get()
    //     ->map(function ($variant) {
    //         // dd($variant);
    //         return [
    //             'product_id' => $variant->product_id,
    //             'product_variant_id' => $variant->id,
    //             'variant_name' => $variant->name,
    //             'qty' => $variant->stocks->where('branch_id', session('current_branch_id'))->sum('stock'),
    //             'serials' => $variant->product_serial/* ->where('branch_id', session('current_branch_id')) */->map(fn ($serial) => [
    //                 'product_serial_id' => $serial->id,
    //                 'serial_number' => $serial->serial_number,
    //                 'status' => $serial->status,
    //                 'note' => null,
    //             ])->toArray(),
    //         ];
    //     })
    //     ->toArray();
    //     // dd($back);
    // }
}
