<?php

namespace App\Filament\Tenant\Resources\Holidays\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HolidayForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Hidden::make('is_generated'),
                Select::make('recurrence_type')
                    ->required()
                    ->label('Repeat Type')
                    // ->columnSpan(2)
                    ->reactive()
                    ->options([
                        'yearly' => __('Yearly'),
                        'monthly' => __('Monthly'),
                        'one_time' => __('One Time'),
                    ]),

                Select::make('scope')
                    ->label('Scope')
                    ->required()
                    ->reactive()
                    ->options([
                        'branch' => __('Branch'),
                        'company' => __('Company'),
                        'national' => __('National'),
                    ])
                    ->default('national'),

                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)
                    ->inline(false),

                Section::make(__('Holiday Information'))
                    ->columnSpan(3)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Name')
                            ->required(),

                        Select::make('branch_id')
                            ->label('Branches')
                            // ->columnSpan(2)
                            ->multiple()
                            ->preload()
                            ->relationship('branches', 'name')
                            ->visible(fn ($get) => $get('scope') === 'branch'),

                        DatePicker::make('date')
                            ->label('Holiday Date')
                            ->live()
                            ->visible(fn ($get) => $get('recurrence_type') === 'one_time')
                            ->required(fn ($get) => $get('recurrence_type') === 'one_time'),

                        TextInput::make('day')
                            ->numeric()
                            ->label('Day of Month')
                            ->visible(fn ($get) => $get('recurrence_type') === 'monthly')
                            ->required(fn ($get) => $get('recurrence_type') === 'monthly'),

                        Grid::make(2)
                            ->schema([
                                Select::make('month')
                                    ->label('Month')
                                    ->visible(fn ($get) => $get('recurrence_type') === 'yearly')
                                    ->required(fn ($get) => $get('recurrence_type') === 'yearly')
                                    ->options([
                                        1 => __('January'),
                                        2 => __('February'),
                                        3 => __('March'),
                                        4 => __('April'),
                                        5 => __('May'),
                                        6 => __('June'),
                                        7 => __('July'),
                                        8 => __('August'),
                                        9 => __('September'),
                                        10 => __('October'),
                                        11 => __('November'),
                                        12 => __('December'),
                                    ])
                                    ->required(),

                                TextInput::make('day')
                                    ->label('Day')
                                    ->numeric()
                                    ->visible(fn ($get) => $get('recurrence_type') === 'yearly')
                                    ->required(fn ($get) => $get('recurrence_type') === 'yearly'),

                            ])
                            ->columnSpanFull(),

                        // TextInput::make('month')
                        //     ->live()
                        //     ->visible(fn ($get) => $get('recurrence_type') === 'yearly'),

                        // TextInput::make('day')
                        //     ->label('Day / Setiap tanggal')
                        //     ->live()
                        //     ->visible(fn ($get) => $get('recurrence_type') === 'yearly' || $get('recurrence_type') === 'monthly'),
                    ]),

            ]);
    }
}
