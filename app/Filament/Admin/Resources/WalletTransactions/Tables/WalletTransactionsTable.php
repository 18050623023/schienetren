<?php

namespace App\Filament\Admin\Resources\WalletTransactions\Tables;

use App\Enums\TransactionCategory;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WalletTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('wallet_id')
                    ->label('Wallet ID')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Type')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'in' => __('In'),
                        'out' => __('Out'),
                        default => (string) $state,
                    })
                    ->searchable(),
                TextColumn::make('category')
                    ->label('Category')
                    ->formatStateUsing(fn ($state): string => $state instanceof TransactionCategory ? $state->getLabel() : (string) $state)
                    ->searchable(),
                TextColumn::make('amount')
                    ->label('Amount')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('balance_before')
                    ->label('Balance Before')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('balance_after')
                    ->label('Balance After')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reference_id')
                    ->label('Reference ID')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reference_type')
                    ->label('Reference Type')
                    ->searchable(),
                TextColumn::make('description')
                    ->label('Description')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('Created at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
