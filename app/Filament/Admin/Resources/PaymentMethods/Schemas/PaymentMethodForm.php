<?php

namespace App\Filament\Admin\Resources\PaymentMethods\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PaymentMethodForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->placeholder('e.g., Bank BCA, OVO, QRIS'),
                TextInput::make('code')
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true)
                    ->placeholder('e.g., bca_transfer, ovo'),
                Select::make('type')
                    ->options([
                        'bank_transfer' => 'Bank Transfer',
                        'e_wallet' => 'E-Wallet',
                        'manual' => 'Manual',
                    ])
                    ->required(),
                TextInput::make('account_name')
                    ->maxLength(255),
                TextInput::make('account_number')
                    ->maxLength(255),
                TextInput::make('admin_fee')
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp')
                    ->required(),
                Textarea::make('instructions')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->default(true)
                    ->required(),
            ]);
    }
}
