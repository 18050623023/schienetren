<?php

namespace App\Filament\Tenant\Resources\EmployeeAssignments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EmployeeAssignmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->badge()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('branch.name')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('start_date')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('end_date')
                    ->placeholder('Masih Aktif')
                    ->badge()
                    ->color(fn ($state) => $state ? 'gray' : 'success')
                    ->sortable()
                    ->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                // EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
