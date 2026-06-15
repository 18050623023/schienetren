<?php

namespace App\Filament\Tenant\Resources\Branches\Schemas;

use App\Filament\Forms\Components\GeofenceMap;
use Dom\Text;
use EduardoRibeiroDev\FilamentLeaflet\Fields\MapPicker;
use EduardoRibeiroDev\FilamentLeaflet\Enums\TileLayer;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

class BranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make('Branch Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required(),

                        TextInput::make('phone')
                            ->required(),

                        Textarea::make('address')
                            ->required(),

                        Toggle::make('is_active')
                            ->required(),
                ]),
                Section::make('Location')
                    ->columns(2)
                    ->schema([
                        TextInput::make('latitude')
                            ->required()
                            ->live()
                            ->default(-7.306442797571482),

                        TextInput::make('longitude')
                            ->required()
                            ->live()
                            ->default(112.72933465285585),

                        TextInput::make('attendance_radius')
                            ->label('Radius Absensi (Meter)')
                            ->numeric()
                            ->default(10)
                            ->required(),
                    ]),

                GeofenceMap::make('map')
                    ->columnSpanFull()
                    ->latitudeField('latitude')
                    ->longitudeField('longitude')
                    ->config([
                        'mode' => 'admin',
                    ]),

                // MapPicker::make('location')
                //     ->height(300)
                //     ->center(-7.2581373, 112.7493065)
                //     ->zoom(12)
                //     ->autoCenter()  // Auto-center to user's location
                //     ->tileLayersUrl(TileLayer::OpenStreetMap)
                //     ->columnSpanFull()
                //     ->live()
                //     ->afterStateUpdated(function (Set $set, $state) {
                //         // dd($state->lat);
                //         // dd(resource_path('js/geofence-map.js'));
                //         $set('latitude', $state->lat);
                //         $set('longitude', $state->lng);
                //     })

            ]);
    }
}
