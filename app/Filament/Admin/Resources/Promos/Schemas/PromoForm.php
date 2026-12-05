<?php

namespace App\Filament\Admin\Resources\Promos\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PromoForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Main Information'))->schema([
                    Grid::make(2)->schema([
                        TextInput::make('code')
                            ->label('Promo Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->alphaDash()
                            ->extraInputAttributes(['style' => 'text-transform: uppercase']),
                        TextInput::make('name')
                            ->label('Promo Name')
                            ->required(),
                    ]),
                    Grid::make(2)->schema([
                        Select::make('target')
                            ->label('Discount Target')
                            ->options([
                                'all' => __('All Transactions'),
                                'topup' => __('Top Up Only'),
                                'plan' => __('Base Plan Only'),
                                'addon' => __('Addon Only'),
                            ])
                            ->default('all')
                            ->required(),
                        Select::make('type')
                            ->label('Discount Type')
                            ->options([
                                'fixed' => __('Fixed Amount (Rp)'),
                                'percentage' => __('Percentage (%)'),
                            ])
                            ->default('fixed')
                            ->live()
                            ->required(),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('value')
                            ->label('Discount Value')
                            ->required()
                            ->numeric()
                            ->prefix(fn (Get $get) => $get('type') === 'percentage' ? '%' : 'Rp'),
                        TextInput::make('max_discount')
                            ->label('Max Discount (Rp)')
                            ->numeric()
                            ->visible(fn (Get $get) => $get('type') === 'percentage')
                            ->helperText(__('Leave blank if there is no maximum limit.')),
                    ]),
                    Grid::make(2)->schema([
                        TextInput::make('min_spend')
                            ->label('Minimum Spend (Rp)')
                            ->required()
                            ->numeric()
                            ->default(0),
                        TextInput::make('usage_limit')
                            ->label('Usage Limit (Total)')
                            ->numeric()
                            ->helperText(__('How many times this promo can be used (blank = unlimited).')),
                    ]),
                ]),

                Section::make(__('Validity Period'))->schema([
                    Grid::make(2)->schema([
                        DateTimePicker::make('start_date')
                            ->label('Valid From'),
                        DateTimePicker::make('end_date')
                            ->label('Valid Until')
                            ->afterOrEqual('start_date'),
                    ]),
                    Toggle::make('is_active')
                        ->label('Active Promo')
                        ->default(true)
                        ->required(),
                ]),
            ]);
    }
}
