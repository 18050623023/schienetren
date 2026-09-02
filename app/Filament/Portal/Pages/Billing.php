<?php

namespace App\Filament\Portal\Pages;

use Filament\Pages\Page;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\PaymentMethod;
use App\Models\UserSubscription;
use App\Services\Payment\PaymentManager;
use BackedEnum;
use UnitEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Filament\Support\Icons\Heroicon;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Illuminate\Http\UploadedFile;

class Billing extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static string|UnitEnum|null $navigationGroup = 'Account';
    protected static ?string $title = 'Billing & Subscription';

    protected string $view = 'filament.portal.pages.billing';

    public function getActiveSubscriptionProperty()
    {
        return Auth::user()->subscriptions()->where('status', 'active')->first();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('subscribe')
                ->label(fn() => $this->activeSubscription ? 'Upgrade Paket' : 'Mulai Berlangganan')
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->modalWidth('7xl')
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->modalContent(fn () => view('filament.portal.components.pricing-cards', [
                    'plans' => Plan::where('type', 'base')->get(),
                    'currentPlanId' => $this->activeSubscription ? $this->activeSubscription->plan_id : null,
                ])),
                
            Action::make('buyAddon')
                ->label('Beli Addon')
                ->icon('heroicon-o-puzzle-piece')
                ->color('success')
                ->modalWidth('7xl')
                ->modalHeading('Pilih Addon Tambahan')
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->modalContent(fn () => view('filament.portal.components.pricing-cards', [
                    'plans' => Plan::where('type', 'addon')->get(),
                    'currentPlanId' => null, // No specific current plan for addons view
                ])),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'packages' => \App\Models\TopupPackage::where('is_active', true)->get(),
            'balance' => Auth::user()->wallet_balance ?? 0,
        ];
    }

    public function subscribeToPlan($planId)
    {
        session()->put('checkout_intent', ['type' => 'subscription', 'plan_id' => $planId]);
        return redirect(Checkout::getUrl());
    }

    public function buyPackage($packageId)
    {
        session()->put('checkout_intent', [
            'type' => 'topup_package',
            'package_id' => $packageId
        ]);
        return redirect(Checkout::getUrl());
    }

    public function manualTopupAction(): Action
    {
        return Action::make('manualTopup')
            ->label('Top Up Sekarang')
            ->modalHeading('Top Up')
            ->form([
                TextInput::make('amount')
                    ->label('Nominal Top Up')
                    ->numeric()
                    ->required()
                    ->minValue(10000),
            ])
            ->action(function (array $data) {
                session()->put('checkout_intent', [
                    'type' => 'manual_topup',
                    'amount' => $data['amount']
                ]);
                return redirect(Checkout::getUrl());
            });
    }

    public function viewPromosAction(): Action
    {
        return Action::make('viewPromos')
            ->label('Lihat Promo')
            ->icon('heroicon-o-gift')
            ->color('success')
            ->modalHeading('Paket Top Up Promo')
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->modalContent(fn () => view('filament.portal.components.promo-packages', [
                'packages' => \App\Models\TopupPackage::where('is_active', true)->get(),
            ]));
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Payment::query()
                    ->where('user_id', Auth::id())
                    ->latest()
            )
            ->columns([
                TextColumn::make('reference_number')->label('No Referensi')->searchable(),
                TextColumn::make('paymentMethod.name')->label('Metode Pembayaran'),
                TextColumn::make('amount')->label('Jumlah')->money('IDR'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'success' => 'success',
                        'failed' => 'danger',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label('Tanggal')->dateTime(),
            ])
            ->recordActions([
                ActionGroup::make([

                    Action::make('cancel')
                        ->label('Batalkan')
                        ->icon('heroicon-o-x-mark')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn ($record) => $record->status === 'pending')
                        ->action(function ($record) {
                            $record->update([
                                'status' => 'cancelled',
                            ]);
                            
                            if ($record->userSubscription) {
                                $record->userSubscription()->update([
                                    'status' => 'cancelled',
                                ]);
                            }
                            
                            Notification::make()
                                ->title('Pembayaran dibatalkan')
                                ->success()
                                ->send();
                        }),
                    ViewAction::make()
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('reference_number')
                                ->label('Reference Number'),
                            Select::make('payment_method_id')
                                ->relationship('paymentMethod', 'name')
                                ->label('Payment Method'),
                            TextInput::make('amount')
                                ->label('Amount')
                                ->numeric(),
                            TextInput::make('status')
                                ->label('Payment Status'),
                            TextInput::make('created_at')
                                ->label('Created at'),
                            TextInput::make('paid_at')
                                ->label('Payment received at'),
                            FileUpload::make('receipt_path')
                                ->columnSpanFull()
                                ->label('Bukti Pembayaran')
                                ->directory('file/payment-subscription/receipts'),
                        ])
                    ])
                ])
            ])
            ->emptyStateHeading('Belum ada riwayat pembayaran');
    }
}
