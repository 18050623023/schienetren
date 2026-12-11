<?php

namespace App\Filament\Admin\Resources\PaymentConfirmations\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentConfirmationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('invoice_id')
                    ->label('Invoice')
                    ->relationship('invoice', 'invoice_number')
                    ->searchable()
                    // ->columnSpanFull()
                    ->preload(),
                Select::make('status')
                    ->label('Status')
                    ->options([
                        'pending' => __('Pending'),
                        'approved' => __('Approved'),
                        'rejected' => __('Rejected'),
                    ]),
                Section::make(__('Payment Information'))
                    ->columns(2)
                    ->schema([
                        Select::make('bank_account_id')
                            ->label('Bank Account')
                            ->relationship('bankAccount', 'account_number')
                            ->searchable()
                            ->preload(),
                        TextInput::make('sender_bank_name')
                            ->label('Sender Bank')
                            ->formatStateUsing(fn ($state, $record) => $record ? $record->sender_bank_name.' - '.$record->sender_account_name : $state),
                        TextInput::make('transfer_amount')
                            ->label('Transfer Amount')
                            ->numeric()
                            ->prefix('Rp'),
                    ]),

                Section::make(__('Approval Information'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('reviewed_by')
                            ->label('Reviewed By')
                            ->numeric(),
                        DateTimePicker::make('reviewed_at')
                            ->label('Reviewed At'),
                        Textarea::make('rejection_reason')
                            ->label('Rejection Reason')
                            ->columnSpanFull(),
                    ]),

                FileUpload::make('proof_file_path')
                    ->label('Payment Proof')
                    ->directory(fn ($record) => $record?->proof_file_path)
                    ->openable()
                    ->downloadable()
                    ->previewable()
                    ->columnSpanFull(),

                Textarea::make('notes')
                    ->label('Notes')
                    ->columnSpanFull(),
            ]);
    }
}
