<?php

namespace App\Filament\Admin\Resources\Users\RelationManagers;

use App\Filament\Admin\Resources\UserSubscriptions\Schemas\UserSubscriptionForm;
use App\Filament\Admin\Resources\UserSubscriptions\Tables\UserSubscriptionsTable;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';

    public function form(Schema $form): Schema
    {
        return UserSubscriptionForm::configure($form);
    }

    public function table(Table $table): Table
    {
        return UserSubscriptionsTable::configure($table)
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
