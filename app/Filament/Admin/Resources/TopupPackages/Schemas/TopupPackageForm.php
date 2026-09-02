<?php

namespace App\Filament\Admin\Resources\TopupPackages\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TopupPackageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->prefix('Rp'),
                TextInput::make('received_balance')
                    ->required()
                    ->numeric()
                    ->prefix('Rp'),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
