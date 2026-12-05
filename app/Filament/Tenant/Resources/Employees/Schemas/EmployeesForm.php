<?php

namespace App\Filament\Tenant\Resources\Employees\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Date;

class EmployeesForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code_pegawai')
                    ->label('Employee Code')
                    ->required(),

                Radio::make('is_active')
                    ->boolean()
                    ->label('Is this employee active?')
                    ->reactive()
                    ->inline()
                    ->default(true),

                Section::make(__('Employee Information'))
                    ->columns(2)
                    ->schema([
                        Select::make('user_id')
                            ->label('User')
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->suffixAction(
                                Action::make('add_role')
                                    ->icon('heroicon-o-plus')
                                    ->url(route('filament.tenant.resources.users.create'))
                                    ->openUrlInNewTab()
                                    ->tooltip(__('Add User'))
                            ),
                        DatePicker::make('join_date')
                            ->label('Join Date')
                            ->default(Date::now()),
                        TextInput::make('phone')
                            ->label('Phone')
                            ->required()
                            ->tel()
                            ->placeholder('8xxxxxxxxxx')
                            ->telRegex('/^8[1-9][0-9]{6,10}$/')
                            ->prefix('+62')
                            ->suffixAction(
                                Action::make('copy')
                                    ->icon('heroicon-o-clipboard')
                                    ->action(fn (Set $set, Get $get) => $set('whatsapp', $get('phone')))
                                    ->tooltip(__('Copy to WhatsApp'))
                            ),
                        TextInput::make('whatsapp')
                            ->label('WhatsApp')
                            ->required()
                            ->prefix('+62')
                            ->tel(),
                        Select::make('gender')
                            ->label('Gender')
                            ->options([
                                'male' => __('Male'),
                                'female' => __('Female'),
                            ]),
                        Textarea::make('address')
                            ->label('Address')
                            ->columnSpan(2)
                            ->required(),
                    ]),

                // Section::make('Informasi Karyawan')
                //     ->columnSpanFull()
                //     ->columns(4)
                //     ->schema([
                //     ])
                //     ->collapsible(),

                // Section::make('Skills')
                //     ->columns(2)
                //     ->schema([

                //     ])
                //     ->collapsible(),

                Repeater::make('skills')
                    ->label('Skills')
                    // ->columnSpan(2)
                    ->relationship('skills') // relasi ke pivot / hasMany
                    ->schema([
                        Select::make('skill_specialization_id')
                            ->label('Skill')
                            ->relationship('skillSpecialization', 'name')
                            ->required()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Skill Name')
                                    ->required(),
                            ]),

                        Select::make('skill_level_id')
                            ->label('Level')
                            ->relationship('skillLevel', 'name')
                            ->required()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label('Level Name')
                                    ->required(),
                            ]),
                    ])
                    ->columns(2),

                Repeater::make('employeeAssignments')
                    ->label('Employee Assignments')
                    ->relationship()
                    ->columnSpan(2)
                    ->columns(5)
                    ->visibleOn('view')
                    ->schema([
                        Select::make('branch_id')
                            ->label('Branch')
                            ->relationship('branch', 'name'),

                        Select::make('work_schedule_id')
                            ->label('Work Schedule')
                            ->relationship('workSchedule', 'name'),

                        DatePicker::make('start_date')
                            ->label('Start Date'),

                        DatePicker::make('end_date')
                            ->label('End Date'),

                        Select::make('roles')
                            ->label('Roles')
                            ->multiple()
                            ->relationship('roles', 'name'),
                    ]),
                // Repeater::make('roles')
                //     ->relationship('roles') // relasi ke pivot / hasMany
                //     ->schema([
                //         Select::make('role_id')
                //             ->relationship('role', 'name')
                //             ->required()
                //     ])
            ]);
    }
}
