<?php

namespace App\Filament\Tenant\Resources\Attendances\Tables;

use Carbon\Carbon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AttendancesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee_assignment_id')
                    ->label('Karyawan')
                    ->getStateUsing(fn ($record) => $record->employeeAssignment->employee->user->name),
                TextColumn::make('date'),
                TextColumn::make('time_in')
                    ->getStateUsing(function ($record) {
                        // dd($record->logs);
                        return Carbon::parse($record->logs?->where('type', 'in')->first()?->logged_at)->toTimeString();
                    }),
                TextColumn::make('time_out')
                    ->getStateUsing(function ($record) {
                        // dd($record->logs);
                        return Carbon::parse($record->logs?->where('type', 'out')->first()?->logged_at)->toTimeString();
                    }),
                TextColumn::make('status'),
                TextColumn::make('notes'),
                TextColumn::make('overtime'),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                // EditAction::make(),
            ])
            ->toolbarActions([
                // BulkActionGroup::make([
                //     DeleteBulkAction::make(),
                // ]),
            ]);
    }
}
