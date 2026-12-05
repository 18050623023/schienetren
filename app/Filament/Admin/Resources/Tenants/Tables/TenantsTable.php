<?php

namespace App\Filament\Admin\Resources\Tenants\Tables;

use App\Services\TenantManagerService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('id')
                    ->label('ID')
                    ->searchable(),
                TextColumn::make('business_name')
                    ->label('Business Name')
                    ->searchable(),
                TextColumn::make('store_mode')
                    ->label('Store Mode')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'retail' ? __('Retail') : __('Service'))
                    ->color(fn (?string $state): string => $state === 'retail' ? 'info' : 'warning')
                    ->sortable(),
                TextColumn::make('domains.domain')
                    ->label('Domain')
                    ->formatStateUsing(fn ($state, $record) => $record->domains->pluck('domain')->join(', '))
                    ->url(fn ($record) => optional($record->domains->first())->domain ? (request()->getScheme().'://'.optional($record->domains->first())->domain) : null)
                    ->openUrlInNewTab()
                    ->searchable(),
                TextColumn::make('subscription.plan.name')
                    ->label('Subscription')
                    ->placeholder(fn ($record) => $record->user?->canBypassSubscription() ? __('Bypass (Manual Features)') : __('No Active Subscription')),
                ToggleColumn::make('is_active')
                    ->label('Active'),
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
                // TrashedFilter::make(),
            ])
            ->recordActions([

                Action::make('sync_features')
                    ->label(__('Sync Features'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn ($record) => (bool) $record->subscription_id)
                    ->requiresConfirmation()
                    ->modalHeading(__('Resync Features'))
                    ->modalDescription(__('This will recalculate all tenant feature limits based on its latest Plan and Add-ons. Continue?'))
                    ->action(function ($record) {
                        if (! $record->subscription) {
                            return;
                        }

                        TenantManagerService::syncSubscriptionFeatures($record->subscription);

                        Notification::make()
                            ->title(__('Features synced successfully!'))
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
                // ForceDeleteAction::make(),
                // RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    // ForceDeleteBulkAction::make(),
                    // RestoreBulkAction::make(),
                ]),
            ]);
    }
}
