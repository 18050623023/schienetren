<?php

namespace App\Filament\Tenant\Resources\Suppliers\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                TextInput::make('name')
                    ->label('Supplier Name')
                    ->required(),
                TextInput::make('company')
                    ->label('Company')
                    ->required(),
                TextInput::make('whatsapp')
                    ->label('WhatsApp')
                    ->required()
                    ->prefix('+62')
                    ->tel(),
                Textarea::make('address')
                    ->label('Address')
                    ->required()
                    ->columnSpan(2),
                Textarea::make('description')
                    ->label('Description'),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }
}
