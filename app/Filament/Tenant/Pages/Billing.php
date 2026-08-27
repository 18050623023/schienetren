<?php

namespace App\Filament\Tenant\Pages;

use Filament\Pages\Page;
use App\Models\Plan;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;

class Billing extends Page
{
    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-credit-card';
    protected string $view = 'filament.tenant.pages.billing';

    protected function getViewData(): array
    {
        $tenant = filament()->getTenant();
        return [
            'wallet_balance' => collect([$tenant])->first()->wallet_balance, // type hinting fallback
            'point_balance' => collect([$tenant])->first()->point_balance,
            'active_subscriptions' => collect([$tenant])->first()->subscriptions()->where('status', 'active')->with('plan')->get(),
            'pending_subscriptions' => collect([$tenant])->first()->subscriptions()->where('status', 'pending')->with('plan')->get(),
            'plans' => Plan::all(),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('buyPlan')
                ->label('Beli Paket / Add-on')
                ->form([
                    Select::make('plan_id')
                        ->label('Pilih Paket')
                        ->options(Plan::all()->mapWithKeys(fn($plan) => [$plan->id => $plan->name . ' - Rp ' . number_format($plan->price)]))
                        ->required(),
                    Radio::make('payment_method')
                        ->label('Metode Pembayaran')
                        ->options([
                            'wallet' => 'Saldo Dompet',
                            'transfer' => 'Transfer Manual (Upload Bukti)',
                        ])
                        ->required()
                        ->live(),
                    FileUpload::make('receipt_path')
                        ->label('Upload Bukti Transfer')
                        ->directory('receipts')
                        ->visible(fn ($get) => $get('payment_method') === 'transfer')
                        ->required(fn ($get) => $get('payment_method') === 'transfer'),
                ])
                ->action(function (array $data) {
                    $tenant = filament()->getTenant();
                    $plan = Plan::find($data['plan_id']);

                    if ($data['payment_method'] === 'wallet') {
                        if ($tenant->wallet_balance < $plan->price) {
                            Notification::make()->title('Saldo tidak mencukupi!')->danger()->send();
                            return;
                        }
                        
                        $tenant->decrement('wallet_balance', $plan->price);
                        $tenant->walletTransactions()->create([
                            'type' => 'debit',
                            'amount' => $plan->price,
                            'description' => 'Pembayaran Paket: ' . $plan->name,
                        ]);

                        $tenant->subscriptions()->create([
                            'plan_id' => $plan->id,
                            'price_at_purchase' => $plan->price,
                            'valid_until' => now()->add($plan->duration, $plan->duration_unit),
                            'auto_renew' => true,
                            'payment_method' => 'wallet',
                            'status' => 'active',
                        ]);

                        Notification::make()->title('Paket berhasil diaktifkan!')->success()->send();
                    } else {
                        $tenant->subscriptions()->create([
                            'plan_id' => $plan->id,
                            'price_at_purchase' => $plan->price,
                            'auto_renew' => false,
                            'payment_method' => 'transfer',
                            'receipt_path' => $data['receipt_path'],
                            'status' => 'pending',
                        ]);

                        Notification::make()->title('Menunggu persetujuan Admin')->warning()->send();
                    }
                }),
        ];
    }
}
