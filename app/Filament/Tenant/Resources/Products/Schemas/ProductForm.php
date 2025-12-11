<?php

namespace App\Filament\Tenant\Resources\Products\Schemas;

use Dom\Text;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Product Code')
                    ->unique('products', 'code')
                    ->columnSpanFull(),


                Section::make()
                    ->columns(1)
                    ->schema([
                        TextInput::make('name')
                            ->required(),

                        Select::make('brand_id')
                            ->searchable()
                            ->preload()
                            ->relationship('brand', 'name')
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->required()
                                    ->label('Brand Name'),
                                Textarea::make('description'),
                            ]),

                        Textarea::make('description')
                        ->rows(5),
                    ]),

                Section::make()
                    ->columns(1)
                    ->schema([
                        Select::make('unit_id')
                            ->label('Satuan')
                            ->searchable()
                            ->preload()
                            ->relationship('unit', 'name')
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->required()
                                    ->label('Unit Name'),
                                Textarea::make('description'),
                            ]),
                        Select::make('categories')
                            ->label('Categories')
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->relationship('categories', 'name')
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->required()
                                    ->label('Category Name'),
                                Textarea::make('description'),
                            ]),

                        TextInput::make('garansi')
                            ->required(),

                        Radio::make('has_sn')
                            ->label('Apakah Produk Memiliki Serial Number?')
                            ->boolean()
                            ->inline()
                    ]),

                Section::make()
                    ->columns(1)
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('has_variant')
                            ->label('Produk Memiliki Variant?')
                            ->reactive()
                            ->default(false),

                        Section::make()
                            ->columns(3)
                            ->hidden(fn (callable $get) => $get('has_variant') === true)
                            ->schema([
                                TextInput::make('sku')
                                    ->hidden(fn (callable $get) => $get('has_variant') === true)->afterStateHydrated(function ($set, $state, $record) {
                                        if (!$record) return;

                                        // ambil variant default (yang variant_name null)
                                        $variant = $record->variants()->first();

                                        if ($variant) {
                                            $set('sku', $variant->sku);
                                        }
                                    }),
                                TextInput::make('purchase_price')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->hidden(fn (callable $get) => $get('has_variant') === true)
                                    ->required()->afterStateHydrated(function ($set, $state,$record) {
                                        if (!$record) return;

                                        // ambil variant default (yang variant_name null)
                                        $variant = $record->variants()->first();

                                        if ($variant) {
                                            $set('purchase_price', $variant->purchase_price);
                                        }
                                    }),
                                TextInput::make('sale_price')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->hidden(fn (callable $get) => $get('has_variant') === true)
                                    ->required()->afterStateHydrated(function ($set, $state, $record) {
                                        if (!$record) return;

                                        // ambil variant default (yang variant_name null)
                                        $variant = $record->variants()->first();

                                        if ($variant) {
                                            $set('sale_price', $variant->sale_price);
                                        }
                                    }),
                            ]),


                        Repeater::make('variants')
                        ->hidden(fn (callable $get) => $get('has_variant') === false)
                        ->label('Variant Product')
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            TextInput::make('name')->required(),
                            TextInput::make('sku'),
                            TextInput::make('purchase_price')
                                ->prefix('Rp')
                                ->numeric()
                                ->required(),
                            TextInput::make('sale_price')
                                ->prefix('Rp')
                                ->numeric()
                                ->required(),
                        ])
                    ])
            ]);
    }
}
