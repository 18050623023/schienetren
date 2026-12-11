<?php

namespace App\Filament\Tenant\Resources\EmployeeAssignments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class EmployeeAssignmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),
                TextColumn::make('employee.name')
                    ->label('Employee')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('start_date')
                    ->label('Start Date')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('end_date')
                    ->label('End Date')
                    ->placeholder(__('Still Active'))
                    ->badge()
                    ->color(fn ($state) => $state ? 'gray' : 'success')
                    ->sortable()
                    ->searchable(),
            ])
            ->emptyStateHeading(fn () => Auth::user()?->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin'])) ? __('No Employee Assignments') : __('Not Assigned Yet'))
            ->emptyStateDescription(fn () => Auth::user()?->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin'])) ? __('You may create an employee assignment using the button below.') : __('You do not have an assignment yet or your assignment has not been configured by an admin.'))
            ->emptyStateIcon(fn () => Auth::user()?->hasRole(settingTenant('tenant_bypass_roles', ['super_admin', 'owner', 'admin'])) ? 'heroicon-o-x-mark' : 'heroicon-o-exclamation-triangle')
            ->filters([
                TrashedFilter::make(),
                //
            ])
            ->recordActions([
                RestoreAction::make(),
                ForceDeleteAction::make(),
                ViewAction::make(),
                // EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
