<?php

namespace App\Filament\Tenant\Resources\WorkSchedules\Schemas;

use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class WorkScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Name')
                    ->required(),

                Radio::make('is_active')
                    ->label('Is this schedule active?')
                    ->boolean()
                    ->inline()
                    ->required()
                    ->default(true),

                Repeater::make('days')
                    ->label('Schedule Days')
                    ->relationship('days')
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([

                        // TextInput::make('day')
                        //     ->label('Nama Hari')
                        //     ->required(),

                        // TextInput::make('day_of_week')
                        //     ->numeric()
                        //     ->placeholder('1 = Senin, 2 = Selasa, dst')
                        //     ->required(),

                        Select::make('day_of_week')
                            ->label('Day of Week')
                            ->options([
                                1 => __('Monday'),
                                2 => __('Tuesday'),
                                3 => __('Wednesday'),
                                4 => __('Thursday'),
                                5 => __('Friday'),
                                6 => __('Saturday'),
                                7 => __('Sunday'),
                            ])
                            ->required(),

                        Select::make('work_shift_id')
                            ->label('Work Shift')
                            ->relationship('workShift', 'name')
                            ->required()
                            ->createOptionForm([
                                Section::make(__('Shift Information'))
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('name')
                                            ->required()
                                            ->label('Shift Name'),
                                        TextInput::make('break_minutes')
                                            ->label('Break Minutes')
                                            ->suffix(__('Minutes'))
                                            ->numeric(),
                                        TextInput::make('late_tolerance')
                                            ->label('Late Tolerance')
                                            ->suffix(__('Minutes'))
                                            ->numeric(),
                                        TextInput::make('overtime_tolerance')
                                            ->label('Overtime Tolerance')
                                            ->suffix(__('Minutes'))
                                            ->numeric(),
                                    ]),

                                Section::make(__('Shift Times'))
                                    ->columns(2)
                                    ->schema([
                                        TimePicker::make('start_time')
                                            ->label('Start Time')
                                            ->required(),
                                        TimePicker::make('end_time')
                                            ->label('End Time')
                                            ->required(),
                                    ]),
                            ]),

                        Radio::make('is_working_days')
                            ->label('Is this a working day?')
                            ->boolean()
                            ->inline()
                            ->required()
                            ->default(true),

                    ]),
            ]);
    }
}
