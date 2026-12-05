<?php

namespace App\Filament\Admin\Resources\Plans\Schemas;

use App\Services\TimeConversionService;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Name')
                    ->required(),
                TextInput::make('slug')
                    ->label('Slug')
                    ->required(),
                TextInput::make('price')
                    ->label('Price')
                    ->required()
                    ->numeric()
                    ->default(0.0)
                    ->prefix('$'),
                TimeConversionService::makeDurationGrid('duration_in_days', 'Duration'),
                TimeConversionService::makeDurationGrid('grace_period_days', 'Grace Period'),
                Toggle::make('is_active')
                    ->label('Active')
                    ->required(),
                Repeater::make('planFeatures')
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->label('Features')
                    ->schema([
                        Select::make('feature_id')
                            ->relationship('feature', 'name')
                            ->label('Feature')
                            ->required()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                        TextInput::make('value')
                            ->label('Value / Limit')
                            ->placeholder(__('e.g. 10, unlimited'))
                        // ->required()
                        ,
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
