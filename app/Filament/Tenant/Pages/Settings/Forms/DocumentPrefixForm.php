<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use App\Enums\TenantFeature;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class DocumentPrefixForm
{
    public static function make(): Tab
    {
        return Tab::make('Prefix Dokumen')
            ->icon(Heroicon::OutlinedDocumentText)
            ->schema([
                Section::make('Prefix Penomoran Dokumen')
                    ->description('Format awalan kode otomatis untuk penomoran dokumen dan transaksi.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('invoice_prefix')
                            ->label('Prefix Invoice')
                            ->placeholder('INV')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->helperText('Contoh: INV -> INV-CABANG-000001'),
                        TextInput::make('repair_prefix')
                            ->label('Prefix Servis / Repair')
                            ->placeholder('REP')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->helperText('Contoh: REP -> REP-CABANG-000001'),
                        TextInput::make('po_prefix')
                            ->label('Prefix Purchase Order (PO)')
                            ->placeholder('PO')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->helperText('Contoh: PO -> PO-20261013-XXXX'),
                        TextInput::make('po_dp_prefix')
                            ->label('Prefix Uang Muka PO (DP)')
                            ->placeholder('PO-DP')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->helperText('Contoh: PO-DP -> PO-DP-PO-20261018-XXXX'),
                        TextInput::make('pay_debt_prefix')
                            ->label('Prefix Bayar Hutang Supplier')
                            ->placeholder('PAY')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->helperText('Contoh: PAY -> PAY-PO-20261018-XXXX-...'),
                        TextInput::make('goods_receipt_prefix')
                            ->label('Prefix Penerimaan Barang (GR)')
                            ->placeholder('GR')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->helperText('Contoh: GR -> GR-20261013-XXXX'),
                        TextInput::make('stock_transfer_prefix')
                            ->label('Prefix Mutasi Stok (TRF)')
                            ->placeholder('TRF')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::STOCK_TRANSFER) ?? false)
                            ->helperText('Contoh: TRF -> TRF-202610-XXXX'),
                        TextInput::make('journal_prefix')
                            ->label('Prefix Jurnal Akuntansi (JRN)')
                            ->placeholder('JRN')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::FINANCE_ADVANCE) ?? false)
                            ->helperText('Contoh: JRN -> JRN-202610-0001'),
                        TextInput::make('pos_prefix')
                            ->label('Prefix Point of Sale (POS)')
                            ->placeholder('POS')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::POS) ?? false)
                            ->helperText('Contoh: POS -> POS-CABANG-20261017-0001'),
                        TextInput::make('pay_repair_prefix')
                            ->label('Prefix Pelunasan Tagihan Servis')
                            ->placeholder('PAY')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->helperText('Contoh: PAY -> PAY-20261018-XXXX'),
                    ]),
            ]);
    }
}
