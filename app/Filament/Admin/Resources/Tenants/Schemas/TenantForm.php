<?php

namespace App\Filament\Admin\Resources\Tenants\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('business_name')
                    ->required()
                    ->maxLength(255)
                    ->unique('tenants', 'business_name')
                    ->label('Business Name'),

                Fieldset::make('Domains')
                    ->relationship('domain')
                    ->schema([
                        TextInput::make('domain')
                            // ->nullable()
                            ->label('Domain/Subdomain')
                            ->unique('domains', 'domain')
                            ->placeholder('mylaundry.test / tenant1.saaslaundry.test')
                            ->required()
                    ]),
                Select::make('user_id')
                    ->label('User Owner Tenant')
                    ->relationship('user', 'name')
                    ->visible(fn () => Auth::user()->hasRole('super_admin'))
                    ->preload()
                    ->searchable(),
                // TextInput::make('domain')
                //     ->label('Domain/Subdomain')
                //     ->unique('domains', 'domain')
                //     ->placeholder('contoh: mylaundry.test')
                //     ->helperText('Gunakan subdomain tenant, misal: tenant1.saaslaundry.test'),

                Toggle::make('is_active')
                    ->required(),

                Section::make('Fitur Tenant')
                ->schema([
                    Toggle::make('features.branch')
                        ->label('Fitur Branch'),

                    Toggle::make('features.client')
                        ->label('Fitur Client'),

                    Toggle::make('features.acm')
                        ->label('Fitur Access Control Management'),
                ])
                ->collapsible()
                ->columnSpanFull()
                ->columns(5),
            ]);
    }
}
