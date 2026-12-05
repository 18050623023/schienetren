<?php

namespace App\Filament\Tenant\Resources\Brands\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Name')
                    ->required(),
                Select::make('type')
                    ->label('Type')
                    ->options([
                        'product' => __('Product'),
                        'device' => __('Device'),
                        'both' => __('Both'),
                    ]),
                Textarea::make('description')
                    ->label('Description'),
            ]);
    }
}
