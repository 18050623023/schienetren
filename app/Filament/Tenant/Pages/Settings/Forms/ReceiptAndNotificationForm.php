<?php

namespace App\Filament\Tenant\Pages\Settings\Forms;

use App\Enums\TenantFeature;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;

class ReceiptAndNotificationForm
{
    public static function make(?Closure $taxOptions = null): Tab
    {
        return Tab::make(__('Receipts & Notifications'))
            ->icon(Heroicon::OutlinedPrinter)
            ->visible(fn (): bool => tenant_has_service_module() || (tenant()?->hasFeatureCode(TenantFeature::POS) ?? false))
            ->schema([
                Section::make(__('POS Cashier Receipt'))
                    ->description(__('Configure default walk-in customer, default POS tax, and thermal cashier receipt text.'))
                    ->visible(fn (): bool => tenant()?->hasFeatureCode(TenantFeature::POS) ?? false)
                    ->columns(2)
                    ->schema([
                        TextInput::make('default_client_name')
                            ->label('Default Walk-in Customer Name')
                            ->placeholder(__('Walk-in Customer'))
                            ->maxLength(120)
                            ->helperText(__('Default customer name for POS transactions without a specific customer selected (automatically linked to the default Client record).')),
                        Select::make('pos_default_tax_id')
                            ->label('Default POS Tax')
                            ->options($taxOptions ?? fn (): array => [])
                            ->searchable()
                            ->nullable()
                            ->placeholder(__('No Default Tax'))
                            ->helperText(__('If selected, this tax rate is automatically pre-selected when opening the POS page.')),
                        TextInput::make('pos_receipt_footer_title')
                            ->label('Receipt Footer Title')
                            ->columnSpanFull()
                            ->placeholder(__('Thank You for Your Visit!')),
                        Textarea::make('pos_receipt_footer_notes')
                            ->label('Receipt Footer Notes / Return Policy')
                            ->columnSpanFull()
                            ->rows(2)
                            ->placeholder(__('Purchased items can be exchanged if covered by official warranty according to store policy.')),
                    ]),

                Section::make(__('Pickup Receipt & Repair Warranty'))
                    ->description(__('Warranty terms & conditions format printed on device pickup receipts.'))
                    ->visible(fn (): bool => tenant_has_service_module())
                    ->columns(2)
                    ->schema([
                        TextInput::make('repair_uncollected_days_limit')
                            ->label('Max Device Pickup Limit (Days)')
                            ->numeric()
                            ->default(30)
                            ->helperText(__('Maximum number of days after repair completion before uncollected devices fall outside store responsibility.')),
                        Textarea::make('repair_terms_and_conditions')
                            ->label('Service Terms & Conditions Clauses')
                            ->columnSpanFull()
                            ->rows(4)
                            ->helperText(__('Warranty and pickup rules printed at the bottom of the receipt.')),
                    ]),

                Section::make(__('WhatsApp Payment Reminder Template'))
                    ->description(__('Automatic message template when staff sends receivable reminders via WhatsApp.'))
                    ->visible(fn (): bool => tenant_has_service_module())
                    ->schema([
                        Textarea::make('repair_whatsapp_reminder_template')
                            ->label('WhatsApp Message')
                            ->rows(4)
                            ->helperText(__('Supported variables: {customer_name}, {brand_name}, {ticket_code}, {amount}, {due_date}')),
                    ]),
            ]);
    }
}
