<?php

namespace App\Filament\Admin\Resources\WalletTransactions\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class WalletTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('wallet_id')
                    ->label('Wallet ID')
                    ->required()
                    ->numeric(),
                TextInput::make('type')
                    ->label('Type')
                    ->required(),
                TextInput::make('category')
                    ->label('Category')
                    ->required(),
                TextInput::make('amount')
                    ->label('Amount')
                    ->required()
                    ->numeric(),
                TextInput::make('balance_before')
                    ->label('Balance Before')
                    ->required()
                    ->numeric(),
                TextInput::make('balance_after')
                    ->label('Balance After')
                    ->required()
                    ->numeric(),
                TextInput::make('reference_id')
                    ->label('Reference ID')
                    ->numeric(),
                TextInput::make('reference_type')
                    ->label('Reference Type'),
                TextInput::make('description')
                    ->label('Description')
                    ->required(),
            ]);
    }
}
