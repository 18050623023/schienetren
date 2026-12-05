<?php

namespace App\Filament\Admin\Resources\Invoices\Schemas;

use App\Models\Addon;
use App\Models\Plan;
use App\Models\Promo;
use App\Models\Wallet;
use App\Services\DatabaseService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\MorphToSelect;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('invoice_number')
                    ->label('Invoice Number')
                    ->required()
                    ->default(fn (): string => 'INV-'.strtoupper(uniqid())),
                Select::make('user_id')
                    ->label('User')
                    ->relationship('user', 'name')
                    ->required(),
                Section::make(__('Amount Information'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('subtotal')
                            ->label('Subtotal')
                            ->required()
                            ->numeric()
                            ->prefix('Rp'),
                        TextInput::make('admin_fee')
                            ->label('Admin Fee')
                            ->required()
                            ->numeric()
                            ->default(fn (): int => settingCentral('admin_fee', 1000)),
                        Select::make('promo_id')
                            ->label('Promo')
                            ->relationship('promo', 'code')
                            ->getOptionLabelFromRecordUsing(fn (Promo $record) => $record->code.' - '.($record->type === 'percentage' ? $record->value.'%' : 'Rp '.number_format($record->value, 0, ',', '.'))),
                        TextInput::make('discount_amount')
                            ->label('Discount Amount')
                            ->required()
                            ->numeric()
                            ->default(0.0),
                        TextInput::make('unique_code')
                            ->label('Unique Code')
                            ->required()
                            ->numeric()
                            ->default(fn (): int => rand(11, 99)),
                        TextInput::make('total_amount')
                            ->label('Total Amount')
                            ->required()
                            ->numeric(),
                    ]),
                Section::make(__('Payment Status Information'))
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Status')
                            ->options(fn (): array => collect(app(DatabaseService::class)->getEnumValues('invoices', 'status'))
                                ->map(fn (string $value): string => match ($value) {
                                    'unpaid' => __('Unpaid'),
                                    'waiting_approval' => __('Waiting Approval'),
                                    'waiting_confirmation' => __('Waiting Confirmation'),
                                    'paid' => __('Paid'),
                                    'rejected' => __('Rejected'),
                                    'cancelled', 'canceled' => __('Cancelled'),
                                    'expired' => __('Expired'),
                                    default => __(str($value)->replace('_', ' ')->title()->toString()),
                                })
                                ->all())
                            ->required()
                            ->default('unpaid'),
                        Select::make('payment_channel')
                            ->label('Payment Channel')
                            ->options(fn (): array => collect(app(DatabaseService::class)->getEnumValues('invoices', 'payment_channel'))
                                ->map(fn (string $value): string => match ($value) {
                                    'manual_transfer' => __('Manual Transfer'),
                                    'wallet' => __('Wallet'),
                                    default => __(str($value)->replace('_', ' ')->title()->toString()),
                                })
                                ->all())
                            ->required()
                            ->default('manual_transfer'),
                        DateTimePicker::make('paid_at')
                            ->label('Paid At'),
                    ]),
                Section::make(__('Invoice Items'))
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('items')
                            ->hiddenLabel()
                            ->relationship()
                            ->schema([
                                MorphToSelect::make('item') // Nama relasi morph di model InvoiceItem
                                    ->label('Select Item')
                                    ->columns(2)
                                    ->types([
                                        MorphToSelect\Type::make(Wallet::class)
                                            ->titleAttribute('user_id')
                                            ->label(__('Wallet Top-Up')),
                                        MorphToSelect\Type::make(Plan::class)
                                            ->titleAttribute('name')
                                            ->label(__('Subscription Plan')),
                                        MorphToSelect\Type::make(Addon::class)
                                            ->titleAttribute('name')
                                            ->label(__('Addon')),
                                    ])
                                    ->required()
                                    ->columnSpan(3),
                                Grid::make(1)
                                    ->schema([
                                        TextInput::make('qty')
                                            ->label('Quantity')
                                            ->required()
                                            ->inlineLabel()
                                            ->numeric(),
                                        TextInput::make('price')
                                            ->label('Price')
                                            ->required()
                                            ->inlineLabel()
                                            ->numeric()
                                            ->prefix('Rp'),
                                    ])
                                    ->columnSpan(2),
                            ])
                            ->columns(5)
                            ->defaultItems(1)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
