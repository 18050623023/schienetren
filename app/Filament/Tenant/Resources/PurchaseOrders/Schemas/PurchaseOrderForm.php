<?php

namespace App\Filament\Tenant\Resources\PurchaseOrders\Schemas;

use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class PurchaseOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Purchase Information'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->default(fn () => rtrim(settingTenant('po_prefix', 'PO'), '-').'-'.date('Ymd').'-'.strtoupper(Str::random(4)))
                            ->required()
                            ->columnSpan(2),
                        Forms\Components\Select::make('created_by')
                            ->relationship('createdBy', 'name')
                            ->label('Created By')
                            ->default(Auth::user()->id)
                            ->disabled()
                            ->dehydrated(),
                        Forms\Components\Select::make('supplier_id')
                            ->label('Supplier')
                            ->relationship('supplier', 'name')
                            ->preload()
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->name} - {$record->company}"
                            )
                            ->createOptionForm([
                                Forms\Components\TextInput::make('name')
                                    ->label('Supplier Name')
                                    // ->columnSpan(1)
                                    ->required(),
                                Forms\Components\TextInput::make('company')
                                    ->label('Company')
                                    ->required(),
                                Forms\Components\TextInput::make('whatsapp')
                                    ->label('WhatsApp')
                                    ->prefix('+62')
                                    ->tel()
                                    ->required(),
                                Forms\Components\Textarea::make('address')
                                    ->label('Address')
                                    ->columnSpan(3)
                                    ->required(),
                                Forms\Components\Textarea::make('description')
                                    ->label('Description')
                                    ->columnSpan(3),
                            ])
                            ->columns(3)
                            ->required(),
                        Forms\Components\Select::make('branch_id')
                            ->label('Branch')
                            ->relationship('branch', 'name')
                            ->default(fn () => session('current_branch_id') ?? 1)
                            ->required(),
                        Forms\Components\DatePicker::make('date')
                            ->label('Date')
                            ->default(now())
                            ->required(),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->columnSpan(2),
                        Forms\Components\FileUpload::make('attachment')
                            ->label('Supplier Invoice Attachment')
                            // ->disk('public')
                            ->directory('purchases/invoices')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                            ->maxSize(10240)
                            ->openable()
                            ->downloadable()
                            ->previewable()
                            ->helperText(__('Upload a photo/PDF of the supplier invoice (Max 10MB)'))
                            ->columnSpan(2),
                    ]),

                Section::make(__('Payment Information'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('payment_method')
                            ->label('Payment Method')
                            ->columnSpanFull()
                            ->default('cash')
                            ->options([
                                'cash' => __('Cash'),
                                'transfer' => __('Transfer'),
                                'credit' => __('Credit'),
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('paid_amount')
                            ->label('Paid Amount')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->required()
                            ->live(debounce: 800)
                            ->afterStateUpdated(fn ($get, $set) => self::hitungSisa($get, $set)),

                        Forms\Components\TextInput::make('discount')
                            ->label('Discount')
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->live(debounce: 800)
                            ->afterStateUpdated(fn ($get, $set) => self::hitungSisa($get, $set)),
                        Forms\Components\TextInput::make('total')
                            ->label('Purchase Total')
                            ->disabled()->dehydrated(true)
                            // ->readOnly()
                            ->numeric()
                            ->prefix('Rp')
                            ->live(debounce: 800)
                            ->required()
                            ->afterStateUpdated(fn ($get, $set) => self::hitungSisa($get, $set)),
                        Forms\Components\TextInput::make('remaining_amount')
                            ->label('Remaining Balance')
                            ->disabled()->dehydrated()
                            ->numeric()
                            ->prefix('Rp')
                            ->live(debounce: 800)
                            ->required(),
                    ]),

                Section::make(__('Items'))
                    ->columnSpanFull()
                    ->description(__('Add products and quantities.'))
                    ->schema(SectionItemForm::schema()),

            ]);
    }

    public static function hitungSisa($get, $set)
    {
        $total = (float) ($get('total') ?? 0);
        $discount = (float) ($get('discount') ?? 0);
        $paid_amount = (float) ($get('paid_amount') ?? 0);

        $netTotal = max(0, $total - $discount);
        $set('remaining_amount', max(0, $netTotal - $paid_amount));
    }
}
