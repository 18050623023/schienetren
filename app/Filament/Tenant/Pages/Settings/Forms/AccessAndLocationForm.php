<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use App\Enums\TenantFeature;
use App\Filament\Forms\Components\GeofenceMap;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class AccessAndLocationForm
{
    public static function make(Closure $roleOptions): Tab
    {
        return Tab::make('Hak Akses & Lokasi')
            ->icon(Heroicon::OutlinedUserGroup)
            ->schema([
                Section::make('Role Operasional')
                    ->description('Pengaturan hak akses role untuk pengecualian dan operasional.')
                    ->columns(3)
                    ->schema([
                        Select::make('tenant_bypass_roles')
                            ->label('Role Pengecualian (Unlimited Access)')
                            ->multiple()
                            ->options($roleOptions)
                            ->helperText('Role yang memiliki akses penuh untuk admin.'),

                        Select::make('tenant_cs_roles')
                            ->label('Role Customer Service')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->multiple()
                            ->options($roleOptions)
                            ->helperText('Role untuk customer service.'),

                        Select::make('tenant_technical_roles')
                            ->label('Role Technical Support')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->multiple()
                            ->options($roleOptions)
                            ->helperText('Role untuk teknisi.'),
                    ]),

                Section::make('Default Location')
                    ->description('Set koordinat default untuk sistem absensi dan lokasi pusat.')
                    ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false)
                    ->columns(3)
                    ->schema([
                        TextInput::make('default_latitude')
                            ->label('Default Latitude')
                            ->numeric()
                            ->required(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false),
                        TextInput::make('default_longitude')
                            ->label('Default Longitude')
                            ->numeric()
                            ->required(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false),
                        TextInput::make('default_attendance_radius')
                            ->label('Radius Absensi (Meter)')
                            ->numeric()
                            ->default(10)
                            ->helperText('Radius toleransi default saat membuat cabang baru.')
                            ->required(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false),
                        GeofenceMap::make('default_location_map')
                            ->label('Pilih Lokasi di Peta')
                            ->columnSpanFull()
                            ->live()
                            ->latitudeField('default_latitude')
                            ->longitudeField('default_longitude')
                            ->config(fn () => [
                                'mode' => 'admin',
                                'zoom' => 15,
                                'height' => 200,
                            ])
                            ->dehydrated(false),
                    ]),
            ]);
    }
}
