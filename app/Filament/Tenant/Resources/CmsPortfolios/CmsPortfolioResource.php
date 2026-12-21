<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\CmsPortfolios;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\CmsPortfolios\Pages\CreateCmsPortfolio;
use App\Filament\Tenant\Resources\CmsPortfolios\Pages\EditCmsPortfolio;
use App\Filament\Tenant\Resources\CmsPortfolios\Pages\ListCmsPortfolios;
use App\Filament\Tenant\Resources\CmsPortfolios\Schemas\CmsPortfolioForm;
use App\Filament\Tenant\Resources\CmsPortfolios\Tables\CmsPortfoliosTable;
use App\Models\Tenant\Cms\CmsPortfolio;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Resource Filament untuk mengelola Portfolio / Galeri Karya di grup navigasi CMS tenant.
 * Hanya muncul di sidebar bila fitur `CMS_PORTFOLIO` aktif dan user berwenang.
 */
class CmsPortfolioResource extends Resource
{
    protected static ?string $model = CmsPortfolio::class;

    protected static string|UnitEnum|null $navigationGroup = 'CMS';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'cms/portfolios';

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('Portfolio');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Portfolios');
    }

    public static function getNavigationLabel(): string
    {
        return __('Portfolios');
    }

    public static function canViewAny(): bool
    {
        if (! tenant()?->hasFeatureCode(TenantFeature::CMS_PORTFOLIO)) {
            return false;
        }

        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return $user->can('viewAny', CmsPortfolio::class);
    }

    public static function form(Schema $schema): Schema
    {
        return CmsPortfolioForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CmsPortfoliosTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsPortfolios::route('/'),
            'create' => CreateCmsPortfolio::route('/create'),
            'edit' => EditCmsPortfolio::route('/{record}/edit'),
        ];
    }
}
