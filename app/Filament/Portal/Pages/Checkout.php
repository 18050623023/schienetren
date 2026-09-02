<?php

namespace App\Filament\Portal\Pages;

use Filament\Pages\Page;
use App\Models\Plan;
use App\Models\PaymentMethod;
use App\Models\Payment;
use App\Models\UserSubscription;
use App\Services\Payment\PaymentManager;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Filament\Actions\Action;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmptyState;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;

class Checkout extends Page implements HasForms
{
    use InteractsWithForms;

    // protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected string $view = 'filament.portal.pages.checkout';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Checkout';

    public ?array $checkoutIntent = [];
    public ?array $data = [];

    public function mount(): void
    {
        $intent = session('checkout_intent');

        if (!$intent) {
            $this->redirect(Billing::getUrl());
            return;
        }

        $this->checkoutIntent = $intent;
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $intent = $this->checkoutIntent;
        $plan = isset($intent['plan_id']) ? Plan::find($intent['plan_id']) : null;
        $package = isset($intent['package_id']) ? \App\Models\TopupPackage::find($intent['package_id']) : null;
        $user = Auth::user();
        $activeSub = $user->getActiveSubscription();
        $userTenants = $user->tenants;

        return $schema
            ->components([
                Section::make('Ringkasan Pesanan')
                    ->schema([
                        Callout::make('subscription_alert')
                            ->hidden(function () use ($intent, $plan, $activeSub) {
                                if (($intent['type'] ?? '') !== 'subscription') return true;
                                if ($plan && $plan->type === 'addon') return false;
                                
                                return !$activeSub;
                            })
                            ->heading(function () use ($plan, $activeSub) {
                                if ($plan && $plan->type === 'addon') return 'Penambahan Addon';
                                if (!$plan || !$activeSub || !$activeSub->plan) return '';
                                
                                $oldPlan = $activeSub->plan;
                                
                                if ($plan->id == $oldPlan->id) return 'Perpanjang Paket';
                                return 'PENTING: Pergantian Paket';
                            })
                            ->description(function (Get $get) use ($plan, $userTenants, $activeSub) {
                                if ($plan && $plan->type === 'addon') {
                                    $tenantId = $get('tenant_id');
                                    if ($tenantId) {
                                        $tenant = $userTenants->where('id', $tenantId)->first();
                                        if ($tenant) {
                                            $addonKey = $plan->features['addon_key'] ?? null;
                                            $currentValidUntil = $tenant->data['addons'][$addonKey] ?? null;
                                            
                                            if ($currentValidUntil && \Carbon\Carbon::parse($currentValidUntil)->isFuture()) {
                                                $formattedDate = \Carbon\Carbon::parse($currentValidUntil)->translatedFormat('d F Y');
                                                return "Addon ini sedang aktif pada bisnis yang Anda pilih hingga {$formattedDate}. Pembelian ini akan memperpanjang masa aktif Addon Anda.";
                                            }
                                        }
                                    }
                                    return 'Addon akan langsung diaktifkan setelah pembayaran berhasil.';
                                }
                                
                                if (!$plan || !$activeSub || !$activeSub->plan) return '';
                                
                                $oldPlan = $activeSub->plan;
                                
                                if ($plan->id == $oldPlan->id) {
                                    return 'Paket Anda saat ini akan diperpanjang. Sisa hari akan diakumulasikan.';
                                }
                                
                                if ($plan->price >= $oldPlan->price) {
                                    return new HtmlString('Paket baru akan langsung aktif dan menggantikan paket Anda saat ini. <strong>Sisa hari pada paket lama akan hangus.</strong>');
                                } else {
                                    return new HtmlString("Paket baru akan berstatus 'dijadwalkan' dan baru akan mulai aktif secara otomatis setelah masa berlaku paket Anda saat ini habis.");
                                }
                            })
                            ->status(function (Get $get) use ($plan, $userTenants, $activeSub) {
                                if ($plan && $plan->type === 'addon') {
                                    $tenantId = $get('tenant_id');
                                    if ($tenantId) {
                                        $tenant = $userTenants->where('id', $tenantId)->first();
                                        if ($tenant) {
                                            $addonKey = $plan->features['addon_key'] ?? null;
                                            $currentValidUntil = $tenant->data['addons'][$addonKey] ?? null;
                                            
                                            if ($currentValidUntil && \Carbon\Carbon::parse($currentValidUntil)->isFuture()) {
                                                return 'info';
                                            }
                                        }
                                    }
                                    return 'success';
                                }
                                
                                if (!$plan || !$activeSub || !$activeSub->plan) return 'info';
                                
                                $oldPlan = $activeSub->plan;
                                
                                if ($plan->id == $oldPlan->id) return 'info';
                                if ($plan->price >= $oldPlan->price) return 'danger';
                                return 'info';
                            })
                            ->columnSpanFull(),
                        Placeholder::make('plan_name')
                            ->label('Item Tagihan')
                            ->content(function () use ($intent, $plan, $package) {
                                if (($intent['type'] ?? '') === 'subscription') {
                                    return $plan ? 'Langganan: ' . $plan->name : '-';
                                } elseif (($intent['type'] ?? '') === 'topup_package') {
                                    return $package ? 'Top Up Paket: ' . $package->name : '-';
                                } elseif (($intent['type'] ?? '') === 'manual_topup') {
                                    return 'Top Up Manual';
                                }
                                return '-';
                            }),
                        Placeholder::make('plan_price')
                            ->label('Rincian Tagihan')
                            ->content(function (Get $get) use ($intent, $plan, $package) {
                                $price = 0;
                                $receivedBalance = null;

                                if (($intent['type'] ?? '') === 'subscription') {
                                    $price = $plan ? $plan->price : 0;
                                } elseif (($intent['type'] ?? '') === 'topup_package') {
                                    $price = $package ? $package->price : 0;
                                    $receivedBalance = $package ? $package->received_balance : null;
                                } elseif (($intent['type'] ?? '') === 'manual_topup') {
                                    $price = $intent['amount'] ?? 0;
                                }

                                $globalAdminFee = env('GLOBAL_ADMIN_FEE', 0);
                                $methodAdminFee = 0;
                                if ($get('payment_method_id')) {
                                    $method = PaymentMethod::find($get('payment_method_id'));
                                    $methodAdminFee = $method ? $method->admin_fee : 0;
                                }
                                $adminFee = $globalAdminFee + $methodAdminFee;
                                $total = $price + $adminFee;

                                $html = "<div class='text-sm space-y-1' style='min-width: 200px;'>";
                                
                                if (($intent['type'] ?? '') === 'topup_package' && $receivedBalance !== null) {
                                    $html .= "<div style='display: flex; justify-content: space-between;'><span>Nilai Saldo:</span> <span>Rp " . number_format($receivedBalance, 0, ',', '.') . "</span></div>";
                                    $discount = $receivedBalance - $price;
                                    if ($discount > 0) {
                                        $html .= "<div style='display: flex; justify-content: space-between; color: #10b981;'><span>Diskon Promo:</span> <span>-Rp " . number_format($discount, 0, ',', '.') . "</span></div>";
                                    }
                                }

                                $html .= "<div style='display: flex; justify-content: space-between; font-weight: 500;'><span>Subtotal:</span> <span>Rp " . number_format($price, 0, ',', '.') . "</span></div>";
                                
                                if ($adminFee > 0) {
                                    $html .= "<div style='display: flex; justify-content: space-between; color: #6b7280;'><span>Biaya Admin:</span> <span>Rp " . number_format($adminFee, 0, ',', '.') . "</span></div>";
                                }
                                $html .= "<div style='display: flex; justify-content: space-between; font-weight: bold; padding-top: 0.5rem; margin-top: 0.5rem; border-top: 1px solid #e5e7eb;'><span>Total:</span> <span>Rp " . number_format($total, 0, ',', '.') . "</span></div>";
                                $html .= "</div>";

                                return new HtmlString($html);
                            }),
                    ])->columns(2),

                Section::make('Pilih Bisnis Tujuan')
                    ->hidden(function () use ($plan) {
                        return !$plan || $plan->type !== 'addon';
                    })
                    ->schema([
                        Select::make('tenant_id')
                            ->label('Pilih Bisnis')
                            ->options(fn() => $userTenants->pluck('business_name', 'id'))
                            ->required()
                            ->default(fn() => $userTenants->first()?->id)
                            ->reactive(),
                    ]),

                Section::make('Pembayaran')
                    ->schema([
                        Select::make('payment_method_id')
                            ->label('Metode Pembayaran')
                            ->options(PaymentMethod::where('is_active', true)->pluck('name', 'id'))
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(fn($state, callable $set) => $set('payment_method_id', $state)),

                        Placeholder::make('payment_instructions')
                            ->label('Instruksi Pembayaran')
                            ->hidden(fn(Get $get) => !$get('payment_method_id'))
                            ->content(function (Get $get) {
                                $method = PaymentMethod::find($get('payment_method_id'));
                                if (!$method) return null;

                                $html = "<div class='text-sm text-gray-600'>";
                                if ($method->account_number) {
                                    $html .= "<p class='font-semibold'>Nomor Rekening: " . $method->account_number . "</p>";
                                }
                                if ($method->account_name) {
                                    $html .= "<p>Atas Nama: " . $method->account_name . "</p>";
                                }
                                if ($method->instructions) {
                                    $html .= "<p class='mt-2'>" . nl2br(e($method->instructions)) . "</p>";
                                }
                                $html .= "</div>";

                                return new HtmlString($html);
                            }),

                        FileUpload::make('receipt_path')
                            ->label('Unggah Bukti Pembayaran')
                            ->directory(fn() => 'file/payment-subscription/receipts/' . Auth::id())
                            ->getUploadedFileNameForStorageUsing(
                                fn(UploadedFile $file): string => 'receipt-' . now()->format('Y-m-d_His') . '.' . $file->getClientOriginalExtension(),
                            )
                            ->required(),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('submit')
                ->label('Proses Pembayaran')
                ->submit('submit')
                ->color('primary')
        ];
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $intent = $this->checkoutIntent;
        $user = Auth::user();
        
        $tenantId = $data['tenant_id'] ?? null;
        if ($tenantId) {
            $tenant = $user->tenants()->find($tenantId);
        } else {
            $tenant = $user->tenants->first();
        }

        $receiptPath = $data['receipt_path'];
        if (is_array($receiptPath)) {
            $receiptPath = array_values($receiptPath)[0] ?? null;
        }

        $price = 0;
        $paymentType = 'subscription';
        $metadata = [];
        $plan = null;

        if (($intent['type'] ?? '') === 'subscription') {
            $plan = Plan::findOrFail($intent['plan_id']);
            $price = $plan->price;
            $paymentType = 'subscription';
        } elseif (($intent['type'] ?? '') === 'topup_package') {
            $package = \App\Models\TopupPackage::findOrFail($intent['package_id']);
            $price = $package->price;
            $paymentType = 'wallet_topup';
            $metadata['received_balance'] = $package->received_balance;
        } elseif (($intent['type'] ?? '') === 'manual_topup') {
            $price = $intent['amount'];
            $paymentType = 'wallet_topup';
        }

        $globalAdminFee = env('GLOBAL_ADMIN_FEE', 0);
        $methodAdminFee = 0;
        $paymentMethod = PaymentMethod::find($data['payment_method_id']);
        if ($paymentMethod) {
            $methodAdminFee = $paymentMethod->admin_fee;
        }
        $adminFee = $globalAdminFee + $methodAdminFee;
        $totalAmount = $price + $adminFee;

        $payment = Payment::create([
            'reference_number' => 'PAY-' . strtoupper(uniqid()),
            'tenant_id' => $tenant ? $tenant->id : null,
            'user_id' => $user->id,
            'payment_method_id' => $data['payment_method_id'],
            'subtotal' => $price,
            'admin_fee' => $adminFee,
            'amount' => $totalAmount,
            'status' => 'pending',
            'type' => $paymentType,
            'metadata' => empty($metadata) ? null : $metadata,
            'receipt_path' => $receiptPath,
        ]);

        if ($paymentType === 'subscription' && $plan) {
            UserSubscription::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'payment_id' => $payment->id,
                'price_at_purchase' => $plan->price,
                'status' => 'pending',
                'auto_renew' => false,
            ]);
        }

        PaymentManager::process($payment);
        
        session()->forget('checkout_intent');

        Notification::make()
            ->title('Pesanan Berhasil')
            ->body('Bukti pembayaran Anda telah kami terima dan akan segera diproses.')
            ->success()
            ->send();

        $this->redirect(Billing::getUrl());
    }
}
