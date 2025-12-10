<?php

namespace App\Filament\Tenant\Resources\Branches\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;

class BranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                TextInput::make('name')
                    ->required(),

                TextInput::make('phone')
                    ->required(),

                Textarea::make('address')
                    ->required(),

                Toggle::make('is_active')
                    ->required(),



            ]);
    }
}
