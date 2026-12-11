<?php

namespace App\Filament\Tenant\Resources\FinanceExpenses\Schemas;

use App\Enums\TenantFeature;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class FinanceExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Select::make('branch_id')
                    ->label('Branch')
                    ->relationship('branch', 'name')
                    ->default(fn () => session('current_branch_id'))
                    ->required()
                    ->preload()
                    ->searchable(),

                Select::make('finance_account_id')
                    ->label('Expense Account')
                    ->relationship(
                        'account',
                        'name',
                        fn (Builder $query) => $query->whereHas('category', fn ($q) => $q->where('type', 'expense'))
                    )
                    ->required(fn () => tenant()->hasFeatureCode(TenantFeature::FINANCE_ADVANCE))
                    ->visible(fn () => tenant()->hasFeatureCode(TenantFeature::FINANCE_ADVANCE))
                    ->searchable()
                    ->preload(),

                DatePicker::make('date')
                    ->label('Date')
                    ->required()
                    ->default(now()),

                Select::make('payment_method_id')
                    ->label('Payment Method')
                    ->relationship('paymentMethod', 'name')
                    ->searchable()
                    ->preload(),

                TextInput::make('amount')
                    ->label('Amount')
                    ->numeric()
                    ->required()
                    ->prefix('Rp')
                    ->maxValue(999999999999.99),

                TextInput::make('reference_number')
                    ->label('Reference Number (Optional)')
                    ->maxLength(255),

                Textarea::make('description')
                    ->label('Description / Notes')
                    ->required()
                    ->columnSpanFull(),

                Hidden::make('created_by')
                    ->default(fn () => Auth::id()),
            ]);
    }
}
