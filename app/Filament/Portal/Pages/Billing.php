<?php

namespace App\Filament\Portal\Pages;

use App\Models\Addon;
use App\Models\Invoice;
use App\Models\Plan;
use App\Services\BillingService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class Billing extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static string|UnitEnum|null $navigationGroup = 'Account';

    protected string $view = 'filament.portal.pages.billing';

    public static function getNavigationLabel(): string
    {
        return __('Billing & Subscription');
    }

    public function getTitle(): string
    {
        return __('Billing & Subscription');
    }

    public function getActiveSubscriptionProperty()
    {
        return Auth::user()->getActiveSubscription();
    }

    public function getScheduledSubscriptionProperty()
    {
        return Auth::user()->getScheduledSubscription();
    }

    public function toggleAutoRenew()
    {
        $sub = $this->activeSubscription;
        if ($sub) {
            $sub->update(['auto_renew' => ! $sub->auto_renew]);
            Notification::make()
                ->title($sub->auto_renew ? __('Auto-Renew Enabled') : __('Auto-Renew Disabled'))
                ->success()
                ->send();
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('subscribe')
                ->label(fn () => $this->activeSubscription ? __('Upgrade Plan') : __('Start Subscription'))
                ->icon('heroicon-o-sparkles')
                ->color('primary')
                ->modalWidth('7xl')
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->modalContent(fn () => view('filament.portal.components.pricing-cards', [
                    'plans' => BillingService::formatPlansForCards(Plan::with('planFeatures.feature')->where('is_active', true)->get(), false),
                    'currentPlanId' => $this->activeSubscription ? $this->activeSubscription->plan_id : null,
                ])),

            Action::make('buyAddon')
                ->label(__('Buy Addon'))
                ->icon('heroicon-o-puzzle-piece')
                ->color('success')
                ->modalWidth('7xl')
                ->modalHeading(__('Choose Additional Addon'))
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->visible(fn () => $this->activeSubscription)
                ->modalContent(fn () => view('filament.portal.components.pricing-cards', [
                    'plans' => BillingService::formatPlansForCards(Addon::with('addonFeatures.feature')->where('is_active', true)->get(), true),
                    'currentPlanId' => null, // No specific current plan for addons view
                ])),
        ];
    }

    protected function getViewData(): array
    {
        return [
            'balance' => Auth::user()->wallet->balance ?? 0,
        ];
    }

    public function subscribeToPlan($planId)
    {
        session()->put('checkout_intent', ['type' => 'subscription', 'plan_id' => $planId]);

        return redirect(Checkout::getUrl());
    }

    public function buyAddonAction($addonId)
    {
        session()->put('checkout_intent', ['type' => 'addon', 'addon_id' => $addonId]);

        return redirect(Checkout::getUrl());
    }

    public function manualTopupAction(): Action
    {
        return Action::make('manualTopup')
            ->label(__('Top Up Now'))
            ->modalHeading(__('Top Up'))
            ->form([
                TextInput::make('amount')
                    ->label(__('Top Up Amount'))
                    ->numeric()
                    ->required()
                    ->minValue(10000),
            ])
            ->action(function (array $data) {
                session()->put('checkout_intent', [
                    'type' => 'manual_topup',
                    'amount' => $data['amount'],
                ]);

                return redirect(Checkout::getUrl());
            });
    }

    public function viewPromosAction(): Action
    {
        return Action::make('viewPromos')
            ->label(__('View Promos'))
            ->icon('heroicon-o-gift')
            ->color('success')
            ->modalHeading(__('Promo Top Up Packages'))
            ->modalSubmitAction(false)
            ->modalCancelAction(false)
            ->modalContent(fn () => view('filament.portal.components.promo-packages', [
                // 'packages' => \App\Models\TopupPackage::where('is_active', true)->get(),
            ]));
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Invoice::query()
                    ->where('user_id', Auth::id())
                    ->latest()
            )
            ->columns([
                TextColumn::make('invoice_number')->label(__('Invoice Number'))->searchable(),
                TextColumn::make('description')
                    ->label(__('Payment Purpose'))
                    ->getStateUsing(function (Invoice $record) {
                        $item = $record->items->first();
                        if (! $item) {
                            return '-';
                        }
                        if ($item->item_type === 'plan') {
                            return __('Subscription').': '.($item->item->name ?? __('Plan'));
                        } elseif ($item->item_type === 'addon') {
                            return __('Addon').': '.($item->item->name ?? __('Addon'));
                        } elseif ($item->item_type === 'topup') {
                            return __('Balance Top Up');
                        }

                        return ucwords(str_replace('_', ' ', $item->item_type));
                    }),
                TextColumn::make('total_amount')->label(__('Amount'))->money('IDR', locale: 'id', decimalPlaces: 0),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'unpaid' => __('Unpaid'),
                        'waiting_approval' => __('Waiting Approval'),
                        'paid' => __('Paid'),
                        'rejected' => __('Rejected'),
                        'cancelled' => __('Canceled'),
                        'expired' => __('Expired'),
                        default => ucwords(str_replace('_', ' ', $state)),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'unpaid' => 'danger',
                        'waiting_approval' => 'warning',
                        'paid' => 'success',
                        'rejected' => 'danger',
                        'cancelled' => 'gray',
                        'expired' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->label(__('Date'))->dateTime(),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('cancel')
                        ->label(__('Cancel'))
                        ->icon('heroicon-o-x-mark')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn ($record) => in_array($record->status, ['unpaid', 'waiting_approval']))
                        ->action(function ($record) {
                            $record->update(['status' => 'cancelled']);

                            // If there is a payment confirmation waiting, cancel it too
                            if ($record->paymentConfirmation && $record->paymentConfirmation->status === 'pending') {
                                $record->paymentConfirmation->update([
                                    'status' => 'rejected',
                                    'rejection_reason' => __('Canceled by client.'),
                                ]);
                            }

                            Notification::make()
                                ->title(__('Invoice canceled'))
                                ->success()
                                ->send();
                        }),
                    ViewAction::make()
                        ->label(__('Detail'))
                        ->icon('heroicon-o-eye')
                        ->schema([
                            Grid::make(3)->schema([
                                TextEntry::make('invoice_number')
                                    ->label(__('Invoice Number')),
                                TextEntry::make('payment_channel')
                                    ->label(__('Payment Method'))
                                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                                        'wallet' => __('Wallet Balance'),
                                        'manual_transfer' => __('Manual Bank Transfer'),
                                        default => $state ? ucwords(str_replace('_', ' ', $state)) : '-',
                                    }),
                                TextEntry::make('total_amount')
                                    ->label(__('Total'))
                                    ->money('IDR', locale: 'id', decimalPlaces: 0),
                                TextEntry::make('items_description')
                                    ->label(__('Payment For'))
                                    ->formatStateUsing(function ($record) {
                                        $descriptions = [];
                                        foreach ($record->items as $item) {
                                            if ($item->item_type === 'plan') {
                                                $descriptions[] = __('Subscription Plan').': '.($item->item ? $item->item->name : __('Unknown'));
                                            } elseif ($item->item_type === 'topup') {
                                                $descriptions[] = __('Balance Top Up');
                                            } elseif ($item->item_type === 'addon') {
                                                $descriptions[] = __('Addon').': '.($item->item ? $item->item->name : __('Unknown'));
                                            } else {
                                                $descriptions[] = ucfirst($item->item_type);
                                            }
                                        }

                                        return implode(', ', $descriptions) ?: '-';
                                    }),
                                TextEntry::make('status')
                                    ->label(__('Status'))
                                    ->badge()
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'unpaid' => __('Unpaid'),
                                        'waiting_approval' => __('Waiting Approval'),
                                        'paid' => __('Paid'),
                                        'rejected' => __('Rejected'),
                                        'cancelled' => __('Canceled'),
                                        'expired' => __('Expired'),
                                        default => ucwords(str_replace('_', ' ', $state)),
                                    })
                                    ->color(fn (string $state): string => match ($state) {
                                        'unpaid' => 'danger',
                                        'waiting_approval' => 'warning',
                                        'paid' => 'success',
                                        'rejected' => 'danger',
                                        'cancelled' => 'gray',
                                        'expired' => 'gray',
                                        default => 'gray',
                                    }),
                                TextEntry::make('created_at')
                                    ->label(__('Created at'))
                                    ->dateTime(),
                                TextEntry::make('paid_at')
                                    ->label(__('Paid at'))
                                    ->dateTime(),
                            ]),
                            Fieldset::make(__('Manual Payment Information'))
                                ->relationship('paymentConfirmation')
                                ->visible(fn ($record) => $record->paymentConfirmation !== null)
                                ->schema([
                                    TextEntry::make('sender_bank_name')->label(__('Sender Bank')),
                                    TextEntry::make('sender_account_name')->label(__('Sender Name')),
                                    TextEntry::make('transfer_amount')->label(__('Transfer Amount'))->money('IDR', locale: 'id', decimalPlaces: 0),
                                    TextEntry::make('status')
                                        ->label(__('Validation Status'))
                                        ->badge()
                                        ->formatStateUsing(fn (string $state): string => match ($state) {
                                            'pending' => __('Pending'),
                                            'approved' => __('Approved'),
                                            'rejected' => __('Rejected'),
                                            default => ucwords(str_replace('_', ' ', $state)),
                                        })
                                        ->color(fn (string $state): string => match ($state) {
                                            'pending' => 'warning',
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            default => 'gray',
                                        }),

                                    ImageEntry::make('proof_file_path')
                                        ->label(__('Payment Proof Preview'))
                                        ->width(500)
                                        ->openUrlInNewTab()
                                        ->columnSpanFull()
                                        ->url(fn ($record) => Storage::temporaryUrl($record->proof_file_path, now()->addMinutes(5)))
                                        ->visible(function ($record) {
                                            if (! $record || ! $record->proof_file_path) {
                                                return false;
                                            }
                                            $ext = strtolower(pathinfo($record->proof_file_path, PATHINFO_EXTENSION));

                                            return in_array($ext, config('custom.file.image_extensions', []));
                                        }),

                                    TextEntry::make('proof_file_path_link')
                                        ->hiddenLabel()
                                        ->state(function ($record) {
                                            if (! $record || ! $record->proof_file_path) {
                                                return '';
                                            }

                                            $ext = strtolower(pathinfo($record->proof_file_path, PATHINFO_EXTENSION));
                                            $isImage = in_array($ext, config('custom.file.image_extensions', []));

                                            // return $isImage ? 'Buka Gambar Penuh (Tab Baru)' : 'Download / Lihat Dokumen Bukti';
                                            return __('Download / View Proof Document');
                                        })
                                        ->url(fn ($record): ?string => $record->proof_file_path ? Storage::download($record->proof_file_path) : null)
                                        ->openUrlInNewTab()
                                        ->color('primary')
                                        ->icon(function ($record) {
                                            if (! $record || ! $record->proof_file_path) {
                                                return 'heroicon-o-document';
                                            }
                                            $ext = strtolower(pathinfo($record->proof_file_path, PATHINFO_EXTENSION));

                                            return in_array($ext, config('custom.file.image_extensions', []))
                                                ? 'heroicon-o-arrow-top-right-on-square'
                                                : 'heroicon-o-arrow-down-tray';
                                        })
                                        ->columnSpanFull()
                                        ->visible(fn ($record) => $record->proof_file_path !== null),
                                ])->columns(4),
                        ]),
                ]),
            ])
            ->emptyStateHeading(__('No invoice history yet'));
    }
}
