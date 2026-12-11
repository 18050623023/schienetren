<?php

namespace App\Filament\Tenant\Resources\Units\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Unit Name')
                    ->required(),
                Textarea::make('description')
                    ->label('Description'),
            ]);
    }
}
