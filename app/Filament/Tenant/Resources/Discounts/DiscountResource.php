<?php

namespace App\Filament\Tenant\Resources\Discounts;

use App\Filament\Tenant\Resources\Discounts\Pages\CreateDiscount;
use App\Filament\Tenant\Resources\Discounts\Pages\EditDiscount;
use App\Filament\Tenant\Resources\Discounts\Pages\ListDiscounts;
use App\Filament\Tenant\Resources\Discounts\Schemas\DiscountForm;
use App\Filament\Tenant\Resources\Discounts\Tables\DiscountsTable;
use App\Models\Tenant\Discount;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class DiscountResource extends Resource
{
    protected static ?string $model = Discount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'Discount';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    public static function getModelLabel(): string
    {
        return __('Discount');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Discounts');
    }

    public static function form(Schema $schema): Schema
    {
        return DiscountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DiscountsTable::configure($table);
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
            'index' => ListDiscounts::route('/'),
            'create' => CreateDiscount::route('/create'),
            'edit' => EditDiscount::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
