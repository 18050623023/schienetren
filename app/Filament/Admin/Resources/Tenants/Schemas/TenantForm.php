<?php

namespace App\Filament\Admin\Resources\Tenants\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('business_name'),

                TextInput::make('domain')
                    ->label('Domain/Subdomain')
                    ->unique('domains', 'domain')
                    ->placeholder('contoh: mylaundry.test')
                    ->helperText('Gunakan subdomain tenant, misal: tenant1.saaslaundry.test'),

                Toggle::make('is_active')
                    ->required(),
                TextInput::make('data'),
            ]);
    }
}
