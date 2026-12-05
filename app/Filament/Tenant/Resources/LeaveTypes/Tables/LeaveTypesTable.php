<?php

namespace App\Filament\Tenant\Resources\LeaveTypes\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class LeaveTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable(),
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable(),
                TextColumn::make('default_quota')
                    ->label('Default Quota')
                    ->searchable()
                    ->placeholder(__('Unlimited'))
                // ->formatStateUsing(function ($state, $record) {
                //     // dd($record);
                //     return ($record->is_unlimited) ? 'Unlimited' : $state;
                // })
                ,
                TextColumn::make('reset_period')
                    ->label('Reset Period')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'yearly' => __('Yearly'),
                        'monthly' => __('Monthly'),
                        'one_time' => __('One Time'),
                        'none' => __('None'),
                        default => (string) $state,
                    })
                    ->searchable(),
                ToggleColumn::make('is_paid')
                    ->label('Paid Leave')
                    ->searchable(),
                ToggleColumn::make('require_approval')
                    ->label('Requires Approval')
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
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
