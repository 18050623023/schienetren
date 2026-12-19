<?php

namespace App\Filament\Admin\Resources\Invoices\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')
                    ->label('Invoice Number')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('User')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->numeric()
                    ->sortable()
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                // TextColumn::make('discount_amount')
                //     ->numeric()
                //     ->sortable(),
                // TextColumn::make('unique_code')
                //     ->numeric()
                //     ->sortable(),
                TextColumn::make('total_amount')
                    ->label('Total Amount')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->searchable()
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'unpaid' => __('Unpaid'),
                        'waiting_approval' => __('Waiting Approval'),
                        'waiting_confirmation' => __('Waiting Confirmation'),
                        'paid' => __('Paid'),
                        'rejected' => __('Rejected'),
                        'cancelled', 'canceled' => __('Cancelled'),
                        'expired' => __('Expired'),
                        default => (string) $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        'unpaid' => 'warning',
                        'waiting_confirmation' => 'info',
                        'paid' => 'success',
                        'rejected' => 'info',
                        'canceled' => 'danger',
                        'expired' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('payment_channel')
                    ->label('Payment Channel')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'manual_transfer' => __('Manual Transfer'),
                        'wallet' => __('Wallet'),
                        default => (string) $state,
                    })
                    ->searchable(),
                TextColumn::make('paid_at')
                    ->label('Paid At')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Created at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Updated at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
