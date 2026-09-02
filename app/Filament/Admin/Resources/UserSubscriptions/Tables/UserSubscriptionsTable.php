<?php

namespace App\Filament\Admin\Resources\UserSubscriptions\Tables;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class UserSubscriptionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->recordUrl(null)
            // ->recordAction('view')
            ->columns([
                TextColumn::make('user.name')
                    ->searchable(),
                TextColumn::make('plan.name')
                    ->searchable(),
                TextColumn::make('price_at_purchase')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('valid_until')
                    ->date()
                    ->sortable(),
                IconColumn::make('auto_renew')
                    ->boolean(),
                TextColumn::make('payment.paymentMethod.name')
                    ->searchable()
                    ->default('Create by Admin'),

                TextColumn::make('status')
                    ->badge()
                    ->color(
                        fn($state) => match ($state) {
                            'active' => 'success',
                            'cancelled' => 'danger',
                            'expired' => 'gray',
                            'pending' => 'warning',
                            'past_due' => 'danger',
                            default => 'gray',
                        }
                    )
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ActionGroup::make([

                    EditAction::make(),
                    ViewAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
