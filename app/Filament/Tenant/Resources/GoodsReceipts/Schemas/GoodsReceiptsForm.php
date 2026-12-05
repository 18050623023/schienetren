<?php

namespace App\Filament\Tenant\Resources\GoodsReceipts\Schemas;

use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class GoodsReceiptsForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Forms\Components\TextInput::make('code')
                    ->label('Goods Receipt Code')
                    ->default(fn () => rtrim(settingTenant('goods_receipt_prefix', 'GR'), '-').'-'.date('Ymd').'-'.strtoupper(Str::random(4)))
                    ->required()
                    ->columnSpan(2),

                Section::make(__('Order Information'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\Hidden::make('purchase_order_id')->required(),
                        Forms\Components\Select::make('purchase_order_id_display')
                            ->disabled()
                            ->columnSpan('full')
                            ->label('Purchase Order')
                            ->relationship('purchaseOrder', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->code)
                            ->required(),
                        Forms\Components\Select::make('created_by')
                            ->disabled()
                            ->label('Order Created By')
                            ->relationship('purchaseOrder.createdBy', 'name')
                            ->live()
                            ->dehydrated(),
                        Forms\Components\Select::make('supplier_id')
                            ->disabled()
                            ->label('Supplier')
                            ->live()
                            ->relationship('purchaseOrder.supplier', 'name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->name} - {$record->company}"
                            )
                            ->columns(3)
                            ->required(),
                        Forms\Components\Select::make('branch_id')
                            ->disabled()
                            ->label('Branch')
                            ->relationship('purchaseOrder.branch', 'name')
                            ->required(),
                        Forms\Components\DatePicker::make('order_date')
                            ->disabled()
                            ->label('Order Date')
                            // ->default(now())
                            ->required(),
                        Forms\Components\Textarea::make('order_notes')
                            ->disabled()
                            ->label('Order Notes')
                            ->columnSpan(2),
                    ]),

                Section::make(__('Receipt Information'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('received_by')
                            ->relationship('receivedBy', 'name')
                            ->label('Received By')
                            ->afterStateHydrated(function ($state, $set) {
                                if (empty($state)) {
                                    $set('received_by', Auth::id());
                                }
                            })

                            ->live()
                            ->disabled()
                            ->dehydrated(),

                        Forms\Components\DatePicker::make('date')
                            ->default(now())
                            ->label('Received Date')
                            ->required(),

                        Forms\Components\Textarea::make('notes')
                            ->label('Notes')
                            ->columnSpan(2),

                        Forms\Components\FileUpload::make('attachment')
                            ->label('Delivery Note Attachment')
                            ->disk('public')
                            ->directory('goods-receipts/proofs')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                            ->maxSize(10240)
                            ->openable()
                            ->downloadable()
                            ->previewable()
                            ->helperText(__('Upload a photo/scan of the delivery note from the courier or supplier (Max 10MB)'))
                            ->columnSpan(2),
                    ]),

                Section::make(__('Items'))
                    ->columnSpanFull()
                    ->description(__('Add products and quantities.'))
                    ->schema(SectionItemFormGoodsReceipt::schema()),

            ]);
    }
}
