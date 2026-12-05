<?php

namespace App\Filament\Tenant\Resources\Discounts\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DiscountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Code')
                    ->required(),
                TextInput::make('name')
                    ->label('Name')
                    ->required(),
                Select::make('type')
                    ->label('Type')
                    ->required()
                    ->options([
                        'percentage' => __('Percentage'),
                        'fixed' => __('Fixed Amount'),
                    ]),
                TextInput::make('value')
                    ->label('Value')
                    ->numeric()
                    ->required(),
                TextInput::make('min_transaction')
                    ->label('Minimum Transaction')
                    ->numeric()
                    ->required(),
                TextInput::make('max_discount')
                    ->label('Maximum Discount')
                    ->numeric()
                    ->required(),
                DatePicker::make('start_date')
                    ->label('Start date')
                    ->required(),
                DatePicker::make('end_date')
                    ->label('End date'),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }
}
