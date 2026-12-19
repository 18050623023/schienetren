<?php

namespace App\Filament\Portal\Resources\Businesses\Tables;

use App\Enums\TenantFeature;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class BusinessesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('business_name')
                    ->label('Business Name')
                    ->searchable(),
                TextColumn::make('store_mode')
                    ->label('Store Mode')
                    ->badge()
                    ->icon(fn (?string $state): string => $state === 'retail' ? 'heroicon-m-shopping-bag' : 'heroicon-m-wrench-screwdriver')
                    ->formatStateUsing(fn (?string $state): string => $state === 'retail' ? __('Retail') : __('Service'))
                    ->color(fn (?string $state): string => $state === 'retail' ? 'info' : 'primary')
                    ->sortable(),
                TextColumn::make('domain.domain')
                    ->label('Domain'),
                ToggleColumn::make('is_active')
                    ->label('Status')
                    ->updateStateUsing(function ($record, $state) {
                        if ($state) {
                            $user = Auth::user();
                            if (! User::isBypassSubscriptionUser($user)) {
                                $activeSubscription = $user->getActiveSubscription();

                                if (! $activeSubscription) {
                                    Notification::make()
                                        ->title(__('Activation failed'))
                                        ->body(__('You do not have an active subscription.'))
                                        ->danger()
                                        ->send();

                                    return $record->is_active;
                                }

                                $maxTenants = $activeSubscription->plan->getFeatureValue(TenantFeature::TENANT) ?? 0;

                                $activeCount = $user->tenants()->where('is_active', true)->count();

                                if ($activeCount >= $maxTenants) {
                                    Notification::make()
                                        ->title(__('Quota Limit Reached'))
                                        ->body(__('You have reached the maximum number of active businesses allowed by your subscription plan.'))
                                        ->danger()
                                        ->send();

                                    return $record->is_active;
                                }
                            }
                        }

                        $record->update(['is_active' => $state]);

                        Notification::make()
                            ->title(__('Status updated successfully'))
                            ->success()
                            ->send();

                        return $state;
                    }),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('login_to_business')
                    ->label(__('Open Store'))
                    ->icon('heroicon-o-arrow-right-on-rectangle')
                    ->color('primary')
                    ->url(fn (Tenant $record) => $record->domain?->domain ? (request()->getScheme().'://'.$record->domain->domain.'/admin') : null)
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
