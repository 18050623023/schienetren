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
        return Tab::make(__('Access & Location'))
            ->icon(Heroicon::OutlinedUserGroup)
            ->schema([
                Section::make(__('Operational Roles'))
                    ->description(__('Configure role access permissions for bypass and operational teams.'))
                    ->columns(3)
                    ->schema([
                        Select::make('tenant_bypass_roles')
                            ->label('Bypass Roles (Unlimited Access)')
                            ->multiple()
                            ->options($roleOptions)
                            ->helperText(__('Roles with full administrative access.')),

                        Select::make('tenant_cs_roles')
                            ->label('Customer Service Roles')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->multiple()
                            ->options($roleOptions)
                            ->helperText(__('Roles assigned to customer service staff.')),

                        Select::make('tenant_technical_roles')
                            ->label('Technical Support Roles')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->multiple()
                            ->options($roleOptions)
                            ->helperText(__('Roles assigned to technicians.')),
                    ]),

                Section::make(__('Default Location'))
                    ->description(__('Set default coordinates for the attendance system and head office location.'))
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
                            ->label('Attendance Radius (Meters)')
                            ->numeric()
                            ->default(10)
                            ->helperText(__('Default tolerance radius when creating a new branch.'))
                            ->required(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false),
                        GeofenceMap::make('default_location_map')
                            ->label('Pick Location on Map')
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
