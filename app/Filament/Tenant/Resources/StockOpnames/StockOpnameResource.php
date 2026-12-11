<?php

namespace App\Filament\Tenant\Resources\StockOpnames;

use App\Enums\TenantFeature;
use App\Filament\Tenant\Resources\StockOpnames\Pages\CreateStockOpname;
use App\Filament\Tenant\Resources\StockOpnames\Pages\ListStockOpnames;
use App\Filament\Tenant\Resources\StockOpnames\Pages\ViewInitialStock;
use App\Filament\Tenant\Resources\StockOpnames\RelationManagers\StockOpnameItemsRelationManager;
use App\Filament\Tenant\Resources\StockOpnames\Schemas\StockOpnameForm;
use App\Filament\Tenant\Resources\StockOpnames\Tables\StockOpnamesTable;
use App\Models\Tenant\Branch;
use App\Models\Tenant\Stock;
use App\Models\Tenant\StockOpname;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class StockOpnameResource extends Resource
{
    protected static ?string $model = StockOpname::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?string $recordTitleAttribute = 'reference';

    protected static string|UnitEnum|null $navigationGroup = 'Stock';

    // Menu sidebar Stock Opname khusus untuk fitur berbayar Audit berkala.
    // Pintu masuk Initial Stock berada secara kontekstual di halaman Stocks (ListStocks) untuk semua tenant.
    public static function shouldRegisterNavigation(): bool
    {
        return (bool) tenant()?->hasFeatureCode(TenantFeature::STOCK_OPNAME);
    }

    public static function getNavigationLabel(): string
    {
        return __('Stock Opname');
    }

    public static function getModelLabel(): string
    {
        return __('Stock Opname');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Stock Opnames');
    }

    public static function canCreate(): bool
    {
        $branchId = session('current_branch_id');
        if ($branchId) {
            $hasStock = Stock::where('branch_id', $branchId)->where('stock', '>', 0)->exists();
            $alreadyInitial = StockOpname::where('branch_id', $branchId)->where('type', 'initial')->exists();
            if ($hasStock || $alreadyInitial) {
                return false;
            }
        } else {
            $anyEligible = Branch::where('is_active', true)
                ->whereDoesntHave('stockOpnames', fn ($q) => $q->where('type', 'initial'))
                ->whereDoesntHave('stocks', fn ($q) => $q->where('stock', '>', 0))
                ->exists();
            if (! $anyEligible) {
                return false;
            }
        }

        return parent::canCreate();
    }

    public static function form(Schema $schema): Schema
    {
        return StockOpnameForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockOpnamesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            StockOpnameItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockOpnames::route('/'),
            'audit' => Pages\Audit\AuditStockOpname::route('/audit'),
            'create' => CreateStockOpname::route('/create'),
            'view' => ViewInitialStock::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->when(session('current_branch_id'), fn (Builder $query, $branchId) => $query->where('branch_id', $branchId))
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
