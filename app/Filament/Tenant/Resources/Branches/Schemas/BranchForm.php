<?php

namespace App\Filament\Tenant\Resources\Branches\Schemas;

use App\Enums\TenantFeature;
use App\Filament\Forms\Components\GeofenceMap;
use App\Models\Tenant\Branch;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class BranchForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Section::make(__('Branch Information'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required(),

                        TextInput::make('code')
                            ->label('Branch Code')
                            ->unique('branches', 'code', ignoreRecord: true)
                            ->required(),

                        TextInput::make('phone')
                            ->label('Phone')
                            ->required(),

                        Textarea::make('address')
                            ->label('Address')
                            ->required(),

                        Toggle::make('is_active')
                            ->label('Active')
                            ->required()
                            ->live()
                            ->rules([
                                fn (string $operation, ?Model $record) => function (string $attribute, $value, \Closure $fail) use ($operation, $record) {
                                    if ($value) {
                                        $check = Branch::checkActiveLimit($operation === 'edit' ? $record : null);
                                        if (! $check->passed) {
                                            $fail($check->message);
                                        }
                                    }
                                },
                            ]),
                    ]),
                // Koordinat & peta cabang tampil untuk modul GPS Geofencing maupun Custom Landing Page (peta multi-cabang)
                Section::make(__('Location'))
                    ->columns(2)
                    ->visible(fn (): bool => (tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false)
                        || (tenant()?->hasFeatureCode(TenantFeature::CUSTOM_LANDING_PAGE) ?? false))
                    ->schema([
                        TextInput::make('latitude')
                            ->label('Latitude')
                            ->required(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false)
                            ->live()
                            ->default(fn () => (float) settingTenant('default_latitude', -7.306442797571482)),

                        TextInput::make('longitude')
                            ->label('Longitude')
                            ->required(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false)
                            ->live()
                            ->default(fn () => (float) settingTenant('default_longitude', 112.72933465285585)),

                        TextInput::make('attendance_radius')
                            ->label('Attendance Radius (Meters)')
                            ->numeric()
                            ->default(fn () => (int) settingTenant('default_attendance_radius', 10))
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false)
                            ->required(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false),
                    ]),

                GeofenceMap::make('map')
                    ->label('Map')
                    ->visible(fn (): bool => (tenant()?->hasFeatureCode(TenantFeature::ATTENDANCE_GEOFENCE) ?? false)
                        || (tenant()?->hasFeatureCode(TenantFeature::CUSTOM_LANDING_PAGE) ?? false))
                    ->columnSpanFull()
                    ->latitudeField('latitude')
                    ->longitudeField('longitude')
                    ->config([
                        'mode' => 'admin',
                    ])
                // ->permanentCircle(function (Get $get) {
                //     // $employee_assignment_id = $get('employee_assignment_id');
                //     // if (!$employee_assignment_id) {
                //     //     // Notification::make()
                //     //     //     ->danger()
                //     //     //     ->title('Please select employee first')
                //     //     //     ->send();
                //     // }

                //     // $assignment = EmployeeAssignment::with('branch')->find($employee_assignment_id);

                //     // if (!$assignment || !$assignment->branch) {
                //     //     Notification::make()
                //     //         ->danger()
                //     //         ->title('Branch location not found for this assignment')
                //     //         ->send();
                //     //     return null;
                //     // }

                //     return [
                //         7,
                //         -112.72933465285585,
                //         12 // berikan default jika null
                //     ];
                // })
                ,
            ]);
    }
}
