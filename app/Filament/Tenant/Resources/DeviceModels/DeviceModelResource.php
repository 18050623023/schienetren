<?php

namespace App\Filament\Tenant\Resources\DeviceModels;

use App\Filament\Tenant\Resources\DeviceModels\Pages\CreateDeviceModel;
use App\Filament\Tenant\Resources\DeviceModels\Pages\EditDeviceModel;
use App\Filament\Tenant\Resources\DeviceModels\Pages\ListDeviceModels;
use App\Filament\Tenant\Resources\DeviceModels\Schemas\DeviceModelForm;
use App\Filament\Tenant\Resources\DeviceModels\Tables\DeviceModelsTable;
use App\Models\Tenant\DeviceModel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class DeviceModelResource extends Resource
{
    protected static ?string $model = DeviceModel::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-computer-desktop';

    protected static ?string $recordTitleAttribute = 'name';

    // protected static ?string $navigationGroup = 'Master Data';

    public static function getNavigationGroup(): ?string
    {
        return 'Master Data';
    }

    public static function getModelLabel(): string
    {
        return __('Device Model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Device Models');
    }

    public static function canViewAny(): bool
    {
        if (! tenant_has_service_module()) {
            return false;
        }

        return parent::canViewAny();
    }

    public static function getAuthorizationResponse(string|\UnitEnum $action, ?Model $record = null): Response
    {
        if (! tenant_has_service_module()) {
            return Response::deny(__('The repair & service module is disabled in retail store mode.'));
        }

        return parent::getAuthorizationResponse($action, $record);
    }

    public static function form(Schema $schema): Schema
    {
        return DeviceModelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DeviceModelsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDeviceModels::route('/'),
            'create' => CreateDeviceModel::route('/create'),
            'edit' => EditDeviceModel::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
