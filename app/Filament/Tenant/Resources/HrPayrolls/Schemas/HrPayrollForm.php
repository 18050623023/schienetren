<?php

namespace App\Filament\Tenant\Resources\HrPayrolls\Schemas;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class HrPayrollForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Payroll Information'))
                    ->columns(2)
                    ->schema([
                        Select::make('branch_id')
                            ->label('Branch')
                            ->relationship('branch', 'name')
                            ->required()
                            ->disabledOn('edit'),

                        Select::make('employee_id')
                            ->label('Employee')
                            ->relationship('employee', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->user?->name)
                            ->required()
                            ->disabledOn('edit'),

                        TextInput::make('period')
                            ->label('Period (YYYY-MM)')
                            ->placeholder('2026-10')
                            ->required()
                            ->disabledOn('edit'),

                        Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft' => __('Draft'),
                                'paid' => __('Paid'),
                            ])
                            ->default('draft')
                            ->required(),

                        Select::make('payment_method_id')
                            ->label('Payment Method')
                            ->relationship('paymentMethod', 'name')
                            ->searchable()
                            ->preload(),
                    ]),

                Section::make(__('Amount Summary'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('basic_salary')
                            ->label('Basic Salary')
                            ->prefix('Rp')
                            ->numeric()
                            ->readOnly(),

                        TextInput::make('total_allowance')
                            ->label('Total Allowances & Commissions')
                            ->prefix('Rp')
                            ->numeric()
                            ->readOnly(),

                        TextInput::make('total_deduction')
                            ->label('Total Deductions')
                            ->prefix('Rp')
                            ->numeric()
                            ->readOnly(),

                        TextInput::make('net_salary')
                            ->label('Net Salary (Take Home Pay)')
                            ->prefix('Rp')
                            ->numeric()
                            ->readOnly()
                            ->extraAttributes(['class' => 'font-bold text-primary-600']),
                    ]),

                Section::make(__('Salary Component Breakdown'))
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('items')
                            ->label('Items')
                            ->relationship('items')
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null)
                            ->columns(3)
                            ->schema([
                                Select::make('type')
                                    ->label('Type')
                                    // ->columnSpanFull()
                                    ->options([
                                        'earning' => __('Earning / Allowance'),
                                        'commission' => __('Commission (Service / Item)'),
                                        'deduction' => __('Deduction'),
                                    ])
                                    ->required(),

                                TextInput::make('name')
                                    ->label('Component Name')
                                    ->required(),

                                TextInput::make('amount')
                                    ->label('Amount')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->required(),
                            ])
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false),
                    ]),
            ]);
    }
}
