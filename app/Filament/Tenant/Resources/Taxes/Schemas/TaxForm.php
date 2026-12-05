<?php

namespace App\Filament\Tenant\Resources\Taxes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TaxForm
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
                TextInput::make('rate')
                    ->label('Rate')
                    ->numeric()
                    ->required(),
                Select::make('type')
                    ->label('Type')
                    ->options([
                        'percentage' => __('Percentage'),
                        'fixed' => __('Fixed Amount'),
                    ]),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
                Textarea::make('description')
                    ->label('Description'),
            ]);
    }
}
