<?php

namespace App\Filament\Admin\Resources\Plans\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->options([
                        'base' => 'Base Plan',
                        'addon' => 'Add-on Module',
                    ])
                    ->required()
                    ->default('base'),
                TextInput::make('name')
                    ->required(),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('duration')
                    ->required()
                    ->numeric()
                    ->default(1),
                Select::make('duration_unit')
                    ->options([
                        'day' => 'Days',
                        'week' => 'Weeks',
                        'month' => 'Months',
                        'year' => 'Years',
                    ])
                    ->required()
                    ->default('month'),
                KeyValue::make('features')
                    ->keyLabel('Feature Name')
                    ->valueLabel('Enabled / Limit Value'),
            ]);
    }
}
