<?php

namespace App\Filament\Tenant\Resources\WorkShifts\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkShiftForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Shift Information'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required(),
                        TextInput::make('break_minutes')
                            ->label('Break Minutes')
                            ->numeric()
                            ->suffix(__('Minutes'))
                            ->required(),
                        TextInput::make('late_tolerance')
                            ->label('Late Tolerance')
                            ->numeric()
                            ->suffix(__('Minutes')),
                        TextInput::make('overtime_tolerance')
                            ->label('Overtime Tolerance')
                            ->numeric()
                            ->suffix(__('Minutes')),
                    ]),
                Section::make(__('Shift Time'))
                    ->columns(2)
                    ->schema([
                        TimePicker::make('start_time')
                            ->label('Start Time')
                            ->required(),
                        TimePicker::make('end_time')
                            ->label('End Time')
                            ->required(),
                    ]),
            ]);
    }
}
