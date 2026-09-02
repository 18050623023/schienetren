<?php

namespace App\Filament\Admin\Resources\TopupPackages;

use App\Filament\Admin\Resources\TopupPackages\Pages\CreateTopupPackage;
use App\Filament\Admin\Resources\TopupPackages\Pages\EditTopupPackage;
use App\Filament\Admin\Resources\TopupPackages\Pages\ListTopupPackages;
use App\Filament\Admin\Resources\TopupPackages\Schemas\TopupPackageForm;
use App\Filament\Admin\Resources\TopupPackages\Tables\TopupPackagesTable;
use App\Models\TopupPackage;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TopupPackageResource extends Resource
{
    protected static ?string $model = TopupPackage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;
    protected static string|UnitEnum|null $navigationGroup = 'Billing Management';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return TopupPackageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TopupPackagesTable::configure($table);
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
            'index' => ListTopupPackages::route('/'),
            'create' => CreateTopupPackage::route('/create'),
            'edit' => EditTopupPackage::route('/{record}/edit'),
        ];
    }
}
