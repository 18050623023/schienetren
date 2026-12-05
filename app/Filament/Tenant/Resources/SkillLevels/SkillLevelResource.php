<?php

namespace App\Filament\Tenant\Resources\SkillLevels;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\SkillLevels\Pages\CreateSkillLevel;
use App\Filament\Tenant\Resources\SkillLevels\Pages\EditSkillLevel;
use App\Filament\Tenant\Resources\SkillLevels\Pages\ListSkillLevels;
use App\Filament\Tenant\Resources\SkillLevels\Schemas\SkillLevelForm;
use App\Filament\Tenant\Resources\SkillLevels\Tables\SkillLevelsTable;
use App\Models\Tenant\SkillLevel;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class SkillLevelResource extends Resource
{
    protected static ?string $model = SkillLevel::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Skill Level';

    // protected static string|UnitEnum|null $navigationGroup = 'Skills';
    protected static bool $shouldRegisterNavigation = false;

    public static function getModelLabel(): string
    {
        return __('Skill Level');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Skill Levels');
    }

    public static function canViewAny(): bool
    {
        if (! tenant_has_service_module() || ! tenant()->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT)) {
            return false;
        }

        return Auth::user()?->can('viewAny:skill_level') ?? true;
    }

    public static function getAuthorizationResponse(string|UnitEnum $action, ?Model $record = null): Response
    {
        if (! tenant_has_service_module() || ! tenant()->hasFeatureCode(TenantFeature::SKILL_MANAGEMENT)) {
            return Response::deny(__('Skill management module is not active.'));
        }

        return parent::getAuthorizationResponse($action, $record);
    }

    public static function form(Schema $schema): Schema
    {
        return SkillLevelForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SkillLevelsTable::configure($table);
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
            'index' => ListSkillLevels::route('/'),
            'create' => CreateSkillLevel::route('/create'),
            'edit' => EditSkillLevel::route('/{record}/edit'),
        ];
    }
}
