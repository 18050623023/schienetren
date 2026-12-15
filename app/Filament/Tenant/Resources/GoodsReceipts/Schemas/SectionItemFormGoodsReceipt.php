<?php

namespace App\Filament\Tenant\Resources\GoodsReceipts\Schemas;

use App\Models\Tenant\Product;
use App\Models\Tenant\ProductVariant;
use Filament\Forms;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Notifications\Notification;

class SectionItemFormGoodsReceipt
{
    public static function schema(): array
    {
        return [

            Repeater::make('items')
                ->label('Products')
                ->required()
                ->live()
                // ->relationship('items')
                ->collapsible()
                // ->defaultItems(0)
                ->reorderableWithDragAndDrop(false)
                ->addable(false)
                ->schema([
                    // form hidden purchase oreder id
                    Forms\Components\Hidden::make('purchase_order_item_id')
                        ->dehydrated(),

                    Forms\Components\Hidden::make('has_sn')
                        ->dehydrated(),

                    Forms\Components\Hidden::make('qty')
                        ->dehydrated(false),

                    Forms\Components\Select::make('product_id')
                        ->label('Product')
                        ->options(Product::pluck('name', 'id')->toArray())
                        ->disabled()
                        ->searchable()
                        ->live(debounce: 500)
                        ->required(),

                    Forms\Components\Select::make('product_variant_id')
                        ->label('Variant')
                        ->options(function (callable $get) {
                            if (! $get('product_id')) {
                                return [];
                            }

                            return ProductVariant::where('product_id', $get('product_id'))
                                ->get()
                                ->mapWithKeys(function ($variant) {
                                    return [
                                        $variant->id => filled($variant->name)
                                            ? $variant->name
                                            : $variant->sku,
                                    ];
                                });
                        })
                        ->disabled()
                        ->searchable()
                        ->required(),

                    Forms\Components\TextInput::make('qty_received')
                        ->label('Received Quantity')
                        ->numeric()
                        ->minValue(1)
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                            if ($get('qty') !== null && $state > $get('qty')) {
                                $set('qty_received', $get('qty'));

                                Notification::make()
                                    ->title(__('Cannot exceed the maximum Purchase Order quantity'))
                                    ->warning()
                                    ->send();
                            }
                        })
                        ->required(),

                    // Input SN opsional saat menyimpan Draft (bisa diisi manual per baris/koma atau via Import SN CSV/XLSX).
                    Forms\Components\Textarea::make('serial_numbers_text')
                        ->label(__('Serial Numbers'))
                        ->rows(3)
                        ->disabled(fn (callable $get): bool => ! (bool) $get('has_sn'))
                        ->dehydrated(fn (callable $get): bool => (bool) $get('has_sn'))
                        ->placeholder(fn (callable $get): string => (bool) $get('has_sn') ? "SN-001\nSN-002" : '-')
                        ->helperText(fn (callable $get): ?string => (bool) $get('has_sn')
                            ? __('Enter :qty SN (one per line/comma), or leave blank to import via CSV/XLSX.', [
                                'qty' => max(1, (int) ($get('qty_received') ?: 1)),
                            ])
                            : null),
                ])

                ->table([
                    TableColumn::make(__('Product')),
                    TableColumn::make(__('Variant')),
                    TableColumn::make(__('Received Quantity'))
                        ->width('150px'),
                    TableColumn::make(__('Serial Numbers')),
                ])
                ->required(),
        ];
    }
}
