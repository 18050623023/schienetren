<?php

namespace App\Filament\Tenant\Resources\EmployeeAssignments\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;

class EmployeeAssignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            // ->columns(3)
            ->components([
                Select::make('employee_id')
                    ->relationship('employee', 'id')
                    ->required()
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->user->name)
                    ->disabled(function ($livewire) {
                        return $livewire instanceof RelationManager;
                    })
                    ->default(function ($livewire) {
                        if ($livewire instanceof RelationManager) {
                            return $livewire->getOwnerRecord()->id;
                        }

                        return null;
                    })
                    ->suffixAction(
                        Action::make('add_employee')
                            ->icon('heroicon-o-plus')
                            ->url(route('filament.tenant.resources.employees.create'))
                            ->openUrlInNewTab()
                            ->tooltip('Add Employee')
                    ),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
                    ->required()
                    ->suffixAction(
                        Action::make('add_branch')
                            ->icon('heroicon-o-plus')
                            ->url(route('filament.tenant.resources.branches.create'))
                            ->openUrlInNewTab()
                            ->tooltip('Add Branch')
                    ),
                Select::make('roles')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->required()
                    ->suffixAction(
                        Action::make('add_Role')
                            ->icon('heroicon-o-plus')
                            ->url(route('filament.tenant.resources.roles.create'))
                            ->openUrlInNewTab()
                            ->tooltip('Add Role')
                    ),
                Select::make('work_schedule_id')
                    ->relationship('workSchedule', 'name')
                    ->required()
                    ->suffixAction(
                        Action::make('add_WorkSchedule')
                            ->icon('heroicon-o-plus')
                            ->url(route('filament.tenant.resources.work-schedules.create'))
                            ->openUrlInNewTab()
                            ->tooltip('Add Work Schedule')
                    ),
                DatePicker::make('start_date')
                    ->required(),
                DatePicker::make('end_date'),
            ]);
    }
}
