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
        return Tab::make(__('Document Prefixes'))
            ->icon(Heroicon::OutlinedDocumentText)
            ->schema([
                Section::make(__('Document Numbering Prefixes'))
                    ->description(__('Automatic code prefix format for documents and transactions.'))
                    ->columns(3)
                    ->schema([
                        TextInput::make('invoice_prefix')
                            ->label('Invoice Prefix')
                            ->placeholder('INV')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->helperText(__('Example: INV -> INV-BRANCH-000001')),
                        TextInput::make('repair_prefix')
                            ->label('Repair / Service Prefix')
                            ->placeholder('REP')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->helperText(__('Example: REP -> REP-BRANCH-000001')),
                        TextInput::make('po_prefix')
                            ->label('Purchase Order (PO) Prefix')
                            ->placeholder('PO')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->helperText(__('Example: PO -> PO-20261013-XXXX')),
                        TextInput::make('po_dp_prefix')
                            ->label('PO Down Payment (DP) Prefix')
                            ->placeholder('PO-DP')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->helperText(__('Example: PO-DP -> PO-DP-PO-20261018-XXXX')),
                        TextInput::make('pay_debt_prefix')
                            ->label('Supplier Debt Payment Prefix')
                            ->placeholder('PAY')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->helperText(__('Example: PAY -> PAY-PO-20261018-XXXX-...')),
                        TextInput::make('goods_receipt_prefix')
                            ->label('Goods Receipt (GR) Prefix')
                            ->placeholder('GR')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::PURCHASE_ORDER) ?? false)
                            ->helperText(__('Example: GR -> GR-20261013-XXXX')),
                        TextInput::make('stock_transfer_prefix')
                            ->label('Stock Transfer (TRF) Prefix')
                            ->placeholder('TRF')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::STOCK_TRANSFER) ?? false)
                            ->helperText(__('Example: TRF -> TRF-202610-XXXX')),
                        // Selalu tampil untuk semua tenant karena Initial Stock juga memakai prefix dokumen ini.
                        TextInput::make('stock_opname_prefix')
                            ->label('Stock Opname / Initial Stock (SO) Prefix')
                            ->placeholder('SO')
                            ->helperText(__('Example: SO -> SO-2612-0001')),
                        TextInput::make('journal_prefix')
                            ->label('Accounting Journal (JRN) Prefix')
                            ->placeholder('JRN')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::FINANCE_ADVANCE) ?? false)
                            ->helperText(__('Example: JRN -> JRN-202610-0001')),
                        TextInput::make('pos_prefix')
                            ->label('Point of Sale (POS) Prefix')
                            ->placeholder('POS')
                            ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::POS) ?? false)
                            ->helperText(__('Example: POS -> POS-BRANCH-20261017-0001')),
                        TextInput::make('pay_repair_prefix')
                            ->label('Repair Payment Prefix')
                            ->placeholder('PAY')
                            ->visible(fn (): bool => tenant_has_service_module())
                            ->helperText(__('Example: PAY -> PAY-20261018-XXXX')),
                    ]),
            ]);
    }
}
