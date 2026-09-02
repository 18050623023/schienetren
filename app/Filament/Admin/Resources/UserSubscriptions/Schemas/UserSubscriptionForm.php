<?php

namespace App\Filament\Admin\Resources\UserSubscriptions\Schemas;

use App\Models\Plan;
use App\Services\DatabaseService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class UserSubscriptionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required()
                    ->hidden(fn (\Livewire\Component $livewire) => $livewire instanceof \Filament\Resources\RelationManagers\RelationManager),
                Select::make('plan_id')
                    ->relationship('plan', 'name')
                    ->required()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(function ($state, callable $set, Get $get) {
                        if ($plan = Plan::find($state)) {
                            $set('price_at_purchase', $plan->price);
                        }
                    }),
                TextInput::make('price_at_purchase')
                    ->live()
                    ->required()
                    ->numeric(),
                DatePicker::make('valid_until')
                    ->disabled()
                    ->hiddenOn('create'),
                Toggle::make('auto_renew')
                    ->required(),
                Select::make('status')
                    ->options(app(DatabaseService::class)->getEnumValues('user_subscriptions', 'status'))
                    ->required(),
                Group::make()
                    ->hiddenOn('create')
                    ->columnSpanFull()
                    ->schema([
                        Fieldset::make('Payment Information')
                            ->relationship('payment')
                            ->visible(fn ($record) => $record && $record->payment_id !== null)
                            ->schema([
                                TextInput::make('reference_number')
                                    ->label('Reference Number')
                                    ->disabled(),
                                Select::make('payment_method_id')
                                    ->relationship('paymentMethod', 'name')
                                    ->disabled()
                                    ->label('Payment Method'),
                                Select::make('type')
                                    ->options(app(DatabaseService::class)->getEnumValues('payments', 'type'))
                                    ->disabled()
                                    ->label('Payment Type'),
                                TextInput::make('amount')
                                    ->label('Amount')
                                    ->disabled(),
                                TextInput::make('status')
                                    ->label('Payment Status')
                                    ->disabled(),
                                TextInput::make('created_at')
                                    ->label('Created at')
                                    ->disabled(),
                                TextInput::make('paid_at')
                                    ->label('Paid at')
                                    ->disabled(),
                                FileUpload::make('receipt_path')
                                    ->columnSpanFull()
                                    ->label('Bukti Pembayaran')
                                    ->directory('file/payment-subscription/receipts')
                                    ->disabled(),
                            ])
                            ->columns(4),
                        EmptyState::make('No Payment Information')
                            ->visible(fn ($record) => $record && $record->payment_id === null)
                            ->icon('heroicon-o-information-circle')
                            ->description('No Payment Information, Subscription created by Admin'),
                    ]),
            ]);
    }
}
