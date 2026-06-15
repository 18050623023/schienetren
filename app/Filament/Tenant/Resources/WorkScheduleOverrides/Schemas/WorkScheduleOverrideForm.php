<?php

namespace App\Filament\Tenant\Resources\WorkScheduleOverrides\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;

class WorkScheduleOverrideForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('created_by')->default(Auth::user()->id),
                Select::make('employee_assignment_id')
                    ->relationship('employeeAssignment', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => $record->employee->user->name.' - '.$record->branch->name)
                    ->required(),
                Select::make('work_shift_id')
                    ->relationship('workShift', 'name')
                    ->required(),
                DatePicker::make('date')
                    ->default(Date::now()),
                Radio::make('is_working_days')
                    ->boolean()
                    ->inline(),
                Textarea::make('reason')
                    ->required()
                    ->columnSpan(2),
                Select::make('approved_by')
                    ->relationship('approvedBy', 'name')
                    ->visibleOn('view'),
                TextInput::make('approved_at')
                    ->visibleOn('view'),
                Select::make('rejected_by')
                    ->relationship('rejectedBy', 'name')
                    ->visibleOn('view'),
                TextInput::make('rejected_at')
                    ->visibleOn('view'),
                Select::make('created_by')
                    ->relationship('createdBy', 'name')
                    ->columnSpan(2)
                    ->visibleOn('view'),

            ]);
    }
}
