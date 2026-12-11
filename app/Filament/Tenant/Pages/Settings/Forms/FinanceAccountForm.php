<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use App\Enums\TenantFeature;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class FinanceAccountForm
{
    public static function make(Closure $accountOptions): Tab
    {
        return Tab::make(__('Finance & COA'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::FINANCE_ADVANCE) ?? false)
            ->schema([
                Section::make(__('Finance & Accounting Account Mapping (Chart of Accounts)'))
                    ->description(__('Default account mapping for automatic bookkeeping integration (Debit/Credit Journals and Operating Expenses).'))
                    ->columns(3)
                    ->schema([
                        Select::make('finance_account_cash')
                            ->label('Primary Cash / Bank Account')
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder(__('Select Cash Account...'))
                            ->helperText(__('Default cash account for down payments, debt installments, and operations.')),

                        Select::make('finance_account_inventory')
                            ->label('Inventory Asset Account')
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder(__('Select Inventory Account...'))
                            ->helperText(__('Inventory asset account when goods are received via Goods Receipt.')),

                        Select::make('finance_account_ap')
                            ->label('Accounts Payable (AP)')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder(__('Select Accounts Payable...'))
                            ->helperText(__('Supplier payable liability account for credit purchases / POs.')),

                        Select::make('finance_account_revenue_repair')
                            ->label('Service Revenue Account')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder(__('Select Revenue Account...'))
                            ->helperText(__('Credit account for revenue earned from repair & service jobs.')),

                        Select::make('finance_account_salary_expense')
                            ->label('Employee Salary Expense Account')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PAYROLL) ?? false)
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder(__('Select Salary Expense Account...'))
                            ->helperText(__('Debit account for employee payroll expenses when payslips are paid.')),

                        Select::make('finance_account_general_expense')
                            ->label('General Operating Expense Account')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::FINANCE_EXPENSE) ?? false)
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder(__('Select Operating Expense Account...'))
                            ->helperText(__('Default debit account for other store operating cash expenses.')),
                    ]),
            ]);
    }
}
