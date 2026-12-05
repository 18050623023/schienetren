<?php

namespace App\Filament\Tenant\Resources\Holidays\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class HolidaysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('scope')
                    ->label('Type')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'branch' => __('Branch'),
                        'company' => __('Company'),
                        'national' => __('National'),
                        default => (string) $state,
                    })
                    ->sortable()
                    ->searchable(),
                TextColumn::make('recurrence_type')
                    ->label('Repeat Type')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'yearly' => __('Yearly'),
                        'monthly' => __('Monthly'),
                        'one_time' => __('One Time'),
                        default => (string) $state,
                    })
                    ->sortable()
                    ->searchable(),
                TextColumn::make('branches')
                    ->label('Branch')
                    ->badge()
                    ->state(function ($record) {
                        // dd($record);
                        if ($record->scope === 'branch') {
                            return $record->branches->pluck('name')->all(); // ->join(', ');
                        }

                        return __('All Branches');

                    }),

                TextColumn::make('display_date')
                    ->label('Date')
                    ->searchable()
                    ->sortable(),

                ToggleColumn::make('is_active')
                    ->label('Active'),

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
