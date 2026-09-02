<?php

namespace App\Filament\Admin\Resources\Plans\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Select::make('type')
                    ->options([
                        'base' => 'Base Plan',
                        'addon' => 'Addon',
                    ])
                    ->live()
                    ->default('base')
                    ->required(),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->prefix('Rp'),
                TextInput::make('duration')
                    ->required()
                    ->numeric()
                    ->default(1),
                Select::make('duration_unit')
                    ->options([
                        'forever' => 'Forever',
                        'one_time' => 'One Time',
                        'day' => 'Day',
                        'week' => 'Week',
                        'month' => 'Month',
                        'year' => 'Year',
                    ])
                    ->default('month')
                    ->required(),
                Fieldset::make('Fitur yang diaktifkan')
                    ->schema(function () {
                        $fields = [];
                        foreach (\App\Enums\TenantFeature::cases() as $feature) {
                            if ($feature->getType() === 'boolean') {
                                $fields[] = Toggle::make("features.{$feature->value}")
                                    ->label($feature->getLabel());
                            } else {
                                $fields[] = TextInput::make("features.{$feature->value}")
                                    ->label($feature->getLabel() . ' (Limit/Jumlah)')
                                    ->numeric()
                                    ->default(0);
                            }
                        }
                        return $fields;
                    })
                    ->columns(3)
                    ->columnSpanFull()
                    ->hidden(fn(Get $get) => $get('type') === 'addon'),
                    
                Select::make('features.addon_key')
                    ->label('Pilih Addon')
                    ->options(collect(\App\Enums\TenantAddon::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                    ->visible(fn(Get $get) => $get('type') === 'addon')
                    ->required(fn(Get $get) => $get('type') === 'addon'),
            ]);
    }
}
