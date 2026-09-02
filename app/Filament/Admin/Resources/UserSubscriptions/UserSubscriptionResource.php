<?php

namespace App\Filament\Admin\Resources\UserSubscriptions;

use App\Filament\Admin\Resources\UserSubscriptions\Pages\CreateUserSubscription;
use App\Filament\Admin\Resources\UserSubscriptions\Pages\EditUserSubscription;
use App\Filament\Admin\Resources\UserSubscriptions\Pages\ListUserSubscriptions;
use App\Filament\Admin\Resources\UserSubscriptions\Schemas\UserSubscriptionForm;
use App\Filament\Admin\Resources\UserSubscriptions\Tables\UserSubscriptionsTable;
use App\Models\UserSubscription;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class UserSubscriptionResource extends Resource
{
    protected static ?string $model = UserSubscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;
    protected static string|UnitEnum|null $navigationGroup = 'Billing Management';

    public static function form(Schema $schema): Schema
    {
        return UserSubscriptionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UserSubscriptionsTable::configure($table);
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
            'index' => ListUserSubscriptions::route('/'),
            'create' => CreateUserSubscription::route('/create'),
            'edit' => EditUserSubscription::route('/{record}/edit'),
        ];
    }
}
