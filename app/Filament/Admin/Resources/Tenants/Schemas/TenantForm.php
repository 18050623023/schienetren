<?php

namespace App\Filament\Admin\Resources\Tenants\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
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
                    ->unique('tenants', 'business_name', ignoreRecord: true)
                    ->label('Business Name')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, $state, Set $set, Get $get) {
                        // Hanya otomatis generate pada saat create dan jika domain masih kosong
                        if ($operation === 'create' && empty($get('domain.domain'))) {
                            $slug = \Illuminate\Support\Str::slug($state);
                            $set('domain.domain', $slug . '.' . env('TENANCY_CENTRAL_DOMAIN'));
                        }
                    }),

                Fieldset::make('Domains')
                    ->relationship('domain')
                    ->schema([
                        TextInput::make('domain')
                            ->label('Domain/Subdomain')
                            ->unique('domains', 'domain', ignoreRecord: true)
                            ->placeholder('Contoh: tokosaya.schienetren.test')
                            ->regex('/^[a-zA-Z0-9.\-]+$/')
                            ->validationMessages([
                                'regex' => 'Format domain tidak valid. Hanya boleh menggunakan huruf, angka, titik, dan strip (-). Tanpa spasi.',
                            ])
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
                    ->schema(function () {
                        $toggles = [];
                        foreach (\App\Enums\TenantFeature::cases() as $feature) {
                            if ($feature->getType() === 'boolean') {
                                $toggles[] = Toggle::make("features.{$feature->value}")
                                    ->label($feature->getLabel());
                            } else {
                                $toggles[] = TextInput::make("features.{$feature->value}")
                                    ->label($feature->getLabel() . ' (Limit)')
                                    ->numeric();
                            }
                        }
                        return $toggles;
                    })
                ->collapsible()
                ->columnSpanFull()
                ->columns(5),

                Section::make('Addon Tenant')
                    ->schema(function () {
                        $addons = [];
                        foreach (\App\Enums\TenantAddon::cases() as $addon) {
                            $addons[] = DateTimePicker::make("addons.{$addon->value}")
                                ->label($addon->getLabel() . ' (Valid Until)');
                        }
                        return $addons;
                    })
                ->collapsible()
                ->columnSpanFull()
                ->columns(3),
            ]);
    }
}
