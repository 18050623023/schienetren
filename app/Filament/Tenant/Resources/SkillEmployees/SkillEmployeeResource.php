<?php

namespace App\Filament\Tenant\Resources\SkillEmployees;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\SkillEmployees\Pages\CreateSkillEmployee;
use App\Filament\Tenant\Resources\SkillEmployees\Pages\EditSkillEmployee;
use App\Filament\Tenant\Resources\SkillEmployees\Pages\ListSkillEmployees;
use App\Filament\Tenant\Resources\SkillEmployees\Schemas\SkillEmployeeForm;
use App\Filament\Tenant\Resources\SkillEmployees\Tables\SkillEmployeesTable;
use App\Models\Tenant\SkillEmployee;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SkillEmployeeResource extends Resource
{
    protected static ?string $model = SkillEmployee::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Employee Skill ';

    protected static string|UnitEnum|null $navigationGroup = 'Employees';

    public static function getModelLabel(): string
    {
        return __('Employee Skill');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Employee Skills');
    }

    public static function canViewAny(): bool
    {
        if (! tenant_has_service_module() || ! tenant()->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT)) {
            return false;
        }

        return Auth::user()?->can('viewAny:skill_employee') ?? true;
    }

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        if (! tenant_has_service_module() || ! tenant()->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT)) {
            return Response::deny(__('Skill management module is not active.'));
        }

        return parent::getAuthorizationResponse($action, $record);
    }

    // public static function shouldRegisterNavigation(): bool
    // {
    //     return false;
    // }

    public static function form(Schema $schema): Schema
    {
        return SkillEmployeeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SkillEmployeesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            // SkillSpecializationRelationManager::class
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSkillEmployees::route('/'),
            'create' => CreateSkillEmployee::route('/create'),
            'edit' => EditSkillEmployee::route('/{record}/edit'),
        ];
    }
}
