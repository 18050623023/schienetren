<?php

namespace App\Filament\Admin\Resources\Payments\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Select::make('tenant_id')  
                    ->disabled()
                    ->dehydrated()
                    ->relationship('tenant', 'id'),
                Select::make('user_id')
                    ->disabled()
                    ->dehydrated()
                    ->relationship('user', 'name'),
                TextInput::make('reference_number')
                    ->required()
                    ->disabled()
                    ->dehydrated(),
                Select::make('payment_method_id')
                    ->required()
                    ->searchable()
                    ->relationship('paymentMethod', 'name')
                    ->preload(),
                Grid::make(3)
                    ->columnSpan(2)
                    ->schema([
                        TextInput::make('subtotal')
                            ->numeric(),
                        TextInput::make('admin_fee')
                            ->required()
                            ->numeric()
                            ->default(0.0),
                        TextInput::make('amount')
                            ->required()
                            ->numeric(),
                    ]),
                Select::make('type')
                    ->options(['subscription' => 'Subscription', 'wallet_topup' => 'Wallet topup'])
                    ->required(),
                Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'success' => 'Success',
                        'failed' => 'Failed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->default('pending')
                    ->required(),
                DateTimePicker::make('paid_at'),
                FileUpload::make('receipt_path')
                    ->columnSpanFull()
                    ->label('Unggah Bukti Pembayaran')
                    ->directory(fn() => 'file/payment-subscription/receipts/' . Auth::id())
                    ->getUploadedFileNameForStorageUsing(
                        fn(UploadedFile $file): string => 'receipt-' . now()->format('Y-m-d_His') . '.' . $file->getClientOriginalExtension(),
                    )
                    ->required(),
            ]);
    }
}
