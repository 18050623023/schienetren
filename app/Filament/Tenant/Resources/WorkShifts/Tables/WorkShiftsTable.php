<?php

namespace App\Filament\Tenant\Resources\WorkShifts\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WorkShiftsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Name')
                    ->searchable(),
                TextColumn::make('start_time')
                    ->label('Start Time')
                    ->searchable(),
                TextColumn::make('end_time')
                    ->label('End Time')
                    ->searchable(),
                TextColumn::make('break_minutes')
                    ->label('Break Minutes')
                    ->searchable(),
                TextColumn::make('late_tolerance')
                    ->label('Late Tolerance'),
                TextColumn::make('overtime_tolerance')
                    ->label('Overtime Tolerance'),

            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
