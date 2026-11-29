<?php

namespace App\Filament\Portal\Resources\Businesses\Schemas;

use App\Enums\TenantFeature;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DateTimePicker;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class BusinessForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Toggle::make('is_active')
                    ->label('Aktifkan Bisnis')
                    ->onColor('success')
                    ->offColor('danger')
                    ->default(true)
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('business_name')
                    ->required()
                    ->maxLength(255)
                    ->unique('tenants', 'business_name', ignoreRecord: true)
                    ->label('Nama Bisnis')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, $state, Set $set, Get $get) {
                        if ($operation === 'create' && empty($get('domain.domain'))) {
                            $slug = Str::slug($state);
                            $baseDomain = config('tenancy.tenant_base_domain')
                                ?? collect(config('tenancy.central_domains', []))->first(fn($d) => !in_array($d, ['127.0.0.1', 'localhost']))
                                ?? 'schienetren.test';
                            $set('domain.domain', $slug . '.' . $baseDomain);
                        }
                    }),

                Fieldset::make('Domain Bisnis')
                    ->columnSpan(2)
                    ->relationship('domain')
                    ->schema([
                        TextInput::make('domain')
                            ->label('Domain / Subdomain')
                            ->unique('domains', 'domain', ignoreRecord: true)
                            ->placeholder('Contoh: tokosaya.' . (config('tenancy.tenant_base_domain') ?? collect(config('tenancy.central_domains', []))->first(fn($d) => !in_array($d, ['127.0.0.1', 'localhost'])) ?? 'schienetren.test'))
                            ->regex('/^[a-zA-Z0-9.\-]+$/')
                            ->validationMessages([
                                'regex' => 'Format domain tidak valid. Hanya boleh menggunakan huruf, angka, titik, dan strip (-). Tanpa spasi.',
                            ])
                            ->required()
                    ]),

                

                Select::make('store_mode')
                    ->label('Mode Toko / Jenis Bisnis')
                    ->options([
                        'service' => 'Jasa Servis & Toko (Reparasi)',
                        'retail' => 'Toko Ritel / Non-Reparasi (Produk & Kasir)',
                    ])
                    ->default('service')
                    ->required()
                    ->live()
                    ->disabled(fn (string $operation): bool => $operation !== 'create')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->helperText(fn (string $operation): string => $operation === 'create'
                        ? 'PERHATIAN: Jenis bisnis menentukan struktur menu, dashboard, dan alur operasional toko Anda. Pilihan ini bersifat PERMANEN dan tidak dapat diubah setelah bisnis dibuat.'
                        : 'Mode toko bersifat permanen sejak bisnis dibuat dan tidak dapat diubah.')
                    ->columnSpanFull(),

                TextEntry::make('plan_mode_warning')
                    ->hiddenLabel()
                    ->columnSpanFull()
                    ->visible(function (string $operation, Get $get): bool {
                        if ($operation !== 'create') {
                            return false;
                        }

                        $user = Auth::user();
                        if (!$user || User::isBypassSubscriptionUser($user)) {
                            return false;
                        }

                        $plan = $user->getActiveSubscription()?->plan;
                        if (!$plan) {
                            return false;
                        }

                        $mode = $get('store_mode') ?: 'service';
                        if ($mode === 'retail') {
                            $posVal = $plan->getFeatureValue(TenantFeature::POS);
                            return !in_array($posVal, [true, 1, '1', 'true'], true);
                        }

                        $repairVal = strtolower(trim((string) ($plan->getFeatureValue(TenantFeature::MAX_MONTHLY_REPAIR) ?? '0')));
                        return in_array($repairVal, ['', '0', 'false'], true);
                    })
                    ->state(function (Get $get): HtmlString {
                        $mode = $get('store_mode') ?: 'service';
                        $message = $mode === 'retail'
                            ? 'Peringatan: Paket langganan Anda saat ini belum menyertakan fitur <strong>Kasir Penjualan Ritel (POS)</strong>. POS adalah modul inti untuk Toko Ritel — Anda dapat meng-upgrade paket atau membeli addon POS agar kasir penjualan aktif.'
                            : 'Peringatan: Paket langganan Anda saat ini memiliki kuota <strong>Maksimal Servis per Bulan = 0</strong>. Anda perlu meng-upgrade paket agar dapat membuat tiket servis baru.';

                        return new HtmlString(
                            '<div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-600/50 dark:bg-amber-950/40 dark:text-amber-200">'
                            . $message
                            . '</div>'
                        );
                    }),

                Section::make('Addon Aktif')
                    ->columnSpanFull()
                    ->description('Daftar fitur tambahan yang sedang aktif pada bisnis ini.')
                    ->schema([
                        RepeatableEntry::make('subscriptionAddons') // Pastikan ada relasi subscriptionAddons() di model Tenant
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('addon.name')
                                    ->label('Nama Addon')
                                    ->weight('bold'),
                                TextEntry::make('ends_at')
                                    ->label('Berlaku Sampai')
                                    ->date('d F Y')
                                    ->badge()
                                    ->color(fn ($state) => $state->isPast() ? 'danger' : 'success'),
                            ])
                            ->columns(2)
                    ])

            ]);
    }
}
