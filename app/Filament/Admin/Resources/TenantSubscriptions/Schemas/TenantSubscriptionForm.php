<?php

namespace App\Filament\Admin\Resources\TenantSubscriptions\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TenantSubscriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tenant_id')
                    ->relationship('tenant', 'id')
                    ->required(),
                Select::make('plan_id')
                    ->relationship('plan', 'name')
                    ->required(),
                TextInput::make('price_at_purchase')
                    ->required()
                    ->numeric(),
                DatePicker::make('valid_until'),
                Toggle::make('auto_renew')
                    ->required(),
                TextInput::make('payment_method'),
                TextInput::make('receipt_path'),
                TextInput::make('status')
                    ->required()
                    ->default('active'),
            ]);
    }
}
