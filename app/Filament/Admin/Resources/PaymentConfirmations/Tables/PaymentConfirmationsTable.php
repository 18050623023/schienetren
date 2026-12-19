<?php

namespace App\Filament\Admin\Resources\PaymentConfirmations\Tables;

use App\Services\BillingService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class PaymentConfirmationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice.invoice_number')
                    ->label('Invoice Number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bankAccount.bank_name')
                    ->label('Bank Name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('sender_bank_name')
                    ->label('Sender Bank')
                    ->searchable()
                    ->formatStateUsing(fn ($state, $record) => $record->sender_bank_name.' - '.$record->sender_account_name ?? 'N/A'),
                TextColumn::make('transfer_amount')
                    ->label('Amount')
                    ->numeric()
                    ->sortable()
                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'pending' => __('Pending'),
                        'approved' => __('Approved'),
                        'rejected' => __('Rejected'),
                        default => (string) $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    })
                    ->searchable(),
                TextColumn::make('reviewer.name')
                    ->label('Reviewer')
                    ->sortable(),
                TextColumn::make('reviewed_at')
                    ->label('Reviewed At')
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
                ActionGroup::make([
                    Action::make('approve')
                        ->label(__('Approve'))
                        ->color('success')
                        ->icon('heroicon-o-check-circle')
                        ->requiresConfirmation()
                        ->visible(fn ($record) => $record->status === 'pending')
                        ->form([
                            Textarea::make('notes')
                                ->label('Notes')
                                ->helperText(__('Optional')),
                        ])
                        ->action(function ($record, array $data) {
                            BillingService::approvePaymentConfirmation($record, Auth::id(), $data['notes']);
                            Notification::make()->title(__('Payment Approved'))->success()->send();
                        }),
                    Action::make('reject')
                        ->label(__('Reject'))
                        ->color('danger')
                        ->icon('heroicon-o-x-circle')
                        ->requiresConfirmation()
                        ->form([
                            Textarea::make('reason')
                                ->label('Rejection Reason')
                                ->required(),
                        ])
                        ->visible(fn ($record) => $record->status === 'pending')
                        ->action(function ($record, array $data) {
                            BillingService::rejectPaymentConfirmation($record, Auth::id(), $data['reason']);
                            Notification::make()->title(__('Payment Rejected'))->danger()->send();
                        }),
                    // EditAction::make(),
                    ViewAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', direction: 'desc');
    }
}
