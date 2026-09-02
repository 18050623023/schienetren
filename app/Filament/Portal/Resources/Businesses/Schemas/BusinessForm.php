<?php

namespace App\Filament\Portal\Resources\Businesses\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

class BusinessForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('business_name')
                    ->required()
                    ->maxLength(255)
                    ->unique('tenants', 'business_name', ignoreRecord: true)
                    ->label('Nama Bisnis')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, $state, Set $set, Get $get) {
                        if ($operation === 'create' && empty($get('domain.domain'))) {
                            $slug = Str::slug($state);
                            $set('domain.domain', $slug . '.' . env('TENANCY_CENTRAL_DOMAIN', 'schienetren.test'));
                        }
                    }),

                Fieldset::make('Domain Bisnis')
                    ->relationship('domain')
                    ->schema([
                        TextInput::make('domain')
                            ->label('Domain / Subdomain')
                            ->unique('domains', 'domain', ignoreRecord: true)
                            ->placeholder('Contoh: tokosaya.schienetren.test')
                            ->regex('/^[a-zA-Z0-9.\-]+$/')
                            ->validationMessages([
                                'regex' => 'Format domain tidak valid. Hanya boleh menggunakan huruf, angka, titik, dan strip (-). Tanpa spasi.',
                            ])
                            ->required()
                    ]),

                Section::make('Fitur & Addon')
                    ->schema(function () {
                        $components = [];

                        $components[] = Fieldset::make('Features')->schema(function () {
                            $toggles = [];
                            foreach (\App\Enums\TenantFeature::cases() as $feature) {
                                if ($feature->getType() === 'boolean') {
                                    $toggles[] = Toggle::make("features.{$feature->value}")
                                        ->label($feature->getLabel())
                                        ->disabled();
                                } else {
                                    $toggles[] = TextInput::make("features.{$feature->value}")
                                        ->label($feature->getLabel() . ' (Limit)')
                                        ->numeric()
                                        ->disabled();
                                }
                            }
                            return $toggles;
                        });

                        $components[] = Fieldset::make('Addons (Valid Until)')->schema(function () {
                            $addons = [];
                            foreach (\App\Enums\TenantAddon::cases() as $addon) {
                                $addons[] = DateTimePicker::make("addons.{$addon->value}")
                                    ->label($addon->getLabel())
                                    ->disabled();
                            }
                            return $addons;
                        });

                        return $components;
                    })
                    ->collapsible()
                    ->columnSpanFull(),
            ]);
    }
}
