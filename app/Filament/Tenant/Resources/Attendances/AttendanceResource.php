<?php

namespace App\Filament\Tenant\Resources\Attendances;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\Attendances\Pages\CreateAttendance;
use App\Filament\Tenant\Resources\Attendances\Pages\EditAttendance;
use App\Filament\Tenant\Resources\Attendances\Pages\ListAttendances;
use App\Filament\Tenant\Resources\Attendances\Pages\ViewAttendance;
use App\Filament\Tenant\Resources\Attendances\Schemas\AttendanceForm;
use App\Filament\Tenant\Resources\Attendances\Tables\AttendancesTable;
use App\Models\Tenant\Attendance;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Attendance';
    protected static string|UnitEnum|null $navigationGroup = 'Attendance';

    public static function canViewAny(): bool
    {
        if (! tenant()->hasFeatureCode(TenantFeature::ATTENDANCE)) {
            return false;
        }

        return parent::canViewAny();
    }

    public static function getAuthorizationResponse(string|\UnitEnum $action, ?\Illuminate\Database\Eloquent\Model $record = null): \Illuminate\Auth\Access\Response
    {
        if (! tenant()->hasFeatureCode(TenantFeature::ATTENDANCE)) {
            return \Illuminate\Auth\Access\Response::deny('Fitur Absensi tidak aktif pada tenant ini.');
        }

        return parent::getAuthorizationResponse($action, $record);
    }

    public static function form(Schema $schema): Schema
    {
        return AttendanceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AttendancesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAttendances::route('/'),
            'create' => CreateAttendance::route('/create'),
            'edit' => EditAttendance::route('/{record}/edit'),
            'view' => ViewAttendance::route('/{record}'),
        ];
    }
}
