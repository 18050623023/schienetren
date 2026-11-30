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
        return Tab::make('Keuangan & COA')
            ->icon(Heroicon::OutlinedBanknotes)
            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::FINANCE_ADVANCE) ?? false)
            ->schema([
                Section::make('Pemetaan Akun Keuangan & Akuntansi (Chart of Accounts)')
                    ->description('Pemetaan akun default untuk integrasi pembukuan otomatis (Jurnal Debit/Kredit dan Beban Operasional).')
                    ->columns(3)
                    ->schema([
                        Select::make('finance_account_cash')
                            ->label('Akun Kas / Bank Utama')
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder('Pilih Akun Kas...')
                            ->helperText('Akun kas default untuk pembayaran DP, cicilan hutang, dan operasional.'),

                        Select::make('finance_account_inventory')
                            ->label('Akun Persediaan Barang')
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder('Pilih Akun Persediaan...')
                            ->helperText('Akun aset persediaan saat barang diterima via Goods Receipt.'),

                        Select::make('finance_account_ap')
                            ->label('Akun Hutang Usaha (AP)')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder('Pilih Akun Hutang...')
                            ->helperText('Akun liabilitas hutang supplier saat pembelian tempo / PO.'),

                        Select::make('finance_account_revenue_repair')
                            ->label('Akun Pendapatan Servis')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder('Pilih Akun Pendapatan...')
                            ->helperText('Akun kredit penerimaan pendapatan dari jasa servis & repair.'),

                        Select::make('finance_account_salary_expense')
                            ->label('Akun Beban Gaji Karyawan')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PAYROLL) ?? false)
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder('Pilih Akun Beban Gaji...')
                            ->helperText('Akun debit beban penggajian karyawan saat slip gaji dibayar.'),

                        Select::make('finance_account_general_expense')
                            ->label('Akun Beban Operasional Umum')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::FINANCE_EXPENSE) ?? false)
                            ->options($accountOptions)
                            ->searchable()
                            ->nullable()
                            ->placeholder('Pilih Akun Beban Operasional...')
                            ->helperText('Akun debit default untuk pengeluaran kas operasional toko lainnya.'),
                    ]),
            ]);
    }
}
