<?php

namespace App\Filament\Tenant\Resources\FinanceJournals\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class FinanceJournalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('Journal Information'))
                    ->columns(3)
                    ->schema([
                        Select::make('branch_id')
                            ->label('Branch')
                            ->relationship('branch', 'name')
                            ->default(fn () => session('current_branch_id'))
                            ->required()
                            ->searchable(),

                        DatePicker::make('date')
                            ->label('Journal Date')
                            ->required()
                            ->default(now()),

                        TextInput::make('reference_number')
                            ->label('Reference No. (Auto if empty)')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        Textarea::make('description')
                            ->label('Notes / Memo')
                            ->required()
                            ->columnSpanFull(),

                        Hidden::make('created_by')
                            ->default(fn () => Auth::id()),
                    ]),

                Section::make(__('Transaction Details (Double-Entry)'))
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->columns(4)
                            ->rule(function () {
                                return function (string $attribute, $value, \Closure $fail) {
                                    $totalDebit = 0;
                                    $totalCredit = 0;
                                    if (is_array($value)) {
                                        foreach ($value as $item) {
                                            $totalDebit += (float) ($item['debit'] ?? 0);
                                            $totalCredit += (float) ($item['credit'] ?? 0);
                                        }
                                        if (abs($totalDebit - $totalCredit) > 0.001) {
                                            $fail(__('Total Debit (:debit) must equal Total Credit (:credit).', [
                                                'debit' => $totalDebit,
                                                'credit' => $totalCredit,
                                            ]));
                                        }
                                        if ($totalDebit == 0) {
                                            $fail(__('Transaction value cannot be zero.'));
                                        }
                                    }
                                };
                            })
                            ->schema([
                                Select::make('finance_account_id')
                                    ->label('Account')
                                    ->relationship('account', 'name')
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->columnSpan(2),

                                TextInput::make('debit')
                                    ->label('Debit')
                                    ->numeric()
                                    ->default(0)
                                    ->required(),

                                TextInput::make('credit')
                                    ->label('Credit')
                                    ->numeric()
                                    ->default(0)
                                    ->required(),

                                TextInput::make('description')
                                    ->label('Line Description (Optional)')
                                    ->columnSpanFull(),
                            ])
                            ->defaultItems(2)
                            ->minItems(2)
                            ->addActionLabel(__('Add Journal Line')),
                    ]),
            ]);
    }
}
