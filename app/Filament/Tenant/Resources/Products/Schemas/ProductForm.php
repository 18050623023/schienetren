<?php

namespace App\Filament\Tenant\Resources\Products\Schemas;

use Closure;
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
                    ->required()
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
                            ->required()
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
                                    ->required()
                                    ->hidden(fn (callable $get) => $get('has_variant') === true)
                                    ,
                                TextInput::make('purchase_price')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->hidden(fn (callable $get) => $get('has_variant') === true)
                                    ->required()
                                    ,
                                TextInput::make('sale_price')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->hidden(fn (callable $get) => $get('has_variant') === true)
                                    ->required()
                                    ,
                            ]),


                        Repeater::make('variants')
                        ->hidden(fn (callable $get) => $get('has_variant') === false)
                        ->label('Variant Product')
                        ->relationship()
                        ->columns(4)
                        ->schema([
                            TextInput::make('name')->required(),
                            TextInput::make('sku')
                                ->rule(function ($get) {

                                    return function (string $attribute, $value, Closure $fail) use ($get) {

                                        $items = collect($get('../../variants') ?? []);

                                        $duplicates = $items
                                            ->pluck('sku')
                                            ->filter()
                                            ->countBy()
                                            ->filter(fn ($count) => $count > 1);

                                        if ($duplicates->has($value)) {
                                            $fail('SKU ini sudah dipilih di baris lain.');
                                        }
                                    };
                                })
                                ->required(),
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
