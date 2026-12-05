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
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Attendance';

    protected static string|UnitEnum|null $navigationGroup = 'Attendance';

    public static function getModelLabel(): string
    {
        return __('Attendance');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Attendances');
    }

    public static function canViewAny(): bool
    {
        if (! tenant()->hasFeatureCode(TenantFeature::ATTENDANCE)) {
            return false;
        }

        return parent::canViewAny();
    }

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        if (! tenant()->hasFeatureCode(TenantFeature::ATTENDANCE)) {
            return Response::deny(__('Attendance feature is not active on this tenant.'));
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
