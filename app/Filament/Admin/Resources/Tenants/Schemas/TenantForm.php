<?php

namespace App\Filament\Admin\Resources\Tenants\Schemas;

use App\Enums\TenantFeature;
use App\Models\User;
use App\Services\TenantManagerService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\DB;

class TenantForm
{
    protected static function ownerCanBypassSubscription(mixed $userId): bool
    {
        $owner = $userId ? User::find($userId) : Auth::user();

        return User::isBypassSubscriptionUser($owner);
    }

    protected static function buildManualFeatureComponents(): array
    {
        $components = [
            TextEntry::make('core_feature_warning')
                ->hiddenLabel()
                ->columnSpanFull()
                ->visible(function (Get $get): bool {
                    $mode = $get('store_mode') ?: 'service';
                    if ($mode === 'retail') {
                        return !filter_var($get('custom_features.pos'), FILTER_VALIDATE_BOOLEAN);
                    }

                    $repairQuota = strtolower(trim((string) ($get('custom_features.max_monthly_repair') ?? '')));
                    return in_array($repairQuota, ['0', 'false'], true);
                })
                ->state(function (Get $get): HtmlString {
                    $mode = $get('store_mode') ?: 'service';
                    $message = $mode === 'retail'
                        ? 'Peringatan: Fitur <strong>Kasir Penjualan Ritel (POS)</strong> sedang nonaktif. POS adalah modul inti untuk Toko Ritel — tanpa POS, kasir penjualan tidak akan tersedia.'
                        : 'Peringatan: Kuota <strong>Maksimal Servis per Bulan</strong> bernilai <strong>0</strong>. Tenant mode Servis tidak akan dapat membuat tiket servis baru.';

                    return new HtmlString(
                        '<div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-600/50 dark:bg-amber-950/40 dark:text-amber-200">'
                        . $message
                        . '</div>'
                    );
                }),
        ];

        $managedFeatures = TenantManagerService::getManagedTenantFeatures();
        $casesByGroup = [];
        foreach ($managedFeatures as $case) {
            $casesByGroup[$case->moduleGroup()][] = $case;
        }

        foreach (TenantFeature::moduleGroups() as $groupKey => $meta) {
            $groupCases = $casesByGroup[$groupKey] ?? [];
            if (empty($groupCases)) {
                continue;
            }

            $groupComponents = [];

            if ($groupKey === 'hr') {
                $groupComponents[] = TextEntry::make('hr_employee_disabled_warning')
                    ->hiddenLabel()
                    ->columnSpanFull()
                    ->visible(fn (Get $get): bool => ! filter_var($get('custom_features.' . TenantFeature::EMPLOYEE->value), FILTER_VALIDATE_BOOLEAN))
                    ->state(fn (): HtmlString => new HtmlString(
                        '<div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-600/50 dark:bg-amber-950/40 dark:text-amber-200">'
                        . 'Perhatian: Menonaktifkan <strong>Data Karyawan</strong> akan otomatis menonaktifkan seluruh fitur HR Lifecycle (Absensi, Geofencing, Shift, Hari Libur, Cuti, dan Payroll) serta penugasan staf/teknisi berbasis karyawan.'
                        . '</div>'
                    ));
            }

            foreach ($groupCases as $case) {
                $fieldName = 'custom_features.' . $case->value;
                $isServiceOnly = $case->isServiceOnly();
                $isRetailToggleOnly = $case->isRetailToggleOnly();

                if ($case->getType() === 'limit') {
                    $helperText = $isServiceOnly
                        ? 'Khusus mode Servis & Reparasi. Isi angka kuota, 0 untuk non-aktif, atau "unlimited".'
                        : 'Isi angka kuota, 0 untuk non-aktif, atau "unlimited".';

                    $field = TextInput::make($fieldName)
                        ->label($case->getLabel())
                        ->default('unlimited')
                        ->placeholder('unlimited atau angka')
                        ->helperText($helperText);

                    if ($case === TenantFeature::MAX_MONTHLY_REPAIR) {
                        $field->live(onBlur: true);
                    }
                } else {
                    $field = Toggle::make($fieldName)
                        ->label($case->getLabel())
                        ->default(true)
                        ->dehydrated(true);

                    if ($isServiceOnly) {
                        $field->helperText('Khusus mode Servis & Reparasi.');
                    } elseif ($isRetailToggleOnly) {
                        $field->helperText('Khusus mode Toko Ritel. Pada mode Servis/Hybrid selalu aktif otomatis.');
                    }

                    $dependents = $case->dependentFeatures();
                    if ($case === TenantFeature::POS || ! empty($dependents)) {
                        $field->live();
                    }

                    if (! empty($dependents)) {
                        $field->afterStateUpdated(function ($state, Set $set) use ($dependents): void {
                            if (! filter_var($state, FILTER_VALIDATE_BOOLEAN)) {
                                foreach ($dependents as $dep) {
                                    $set('custom_features.' . $dep->value, false);
                                }
                            }
                        });
                    }

                    $parent = $case->parentFeature();
                    if ($parent !== null) {
                        $ancestorCodes = [];
                        $cursor = $parent;
                        while ($cursor !== null) {
                            $ancestorCodes[] = $cursor->value;
                            $cursor = $cursor->parentFeature();
                        }

                        $field->disabled(function (Get $get) use ($ancestorCodes): bool {
                            foreach ($ancestorCodes as $ancestorCode) {
                                if (! filter_var($get('custom_features.' . $ancestorCode), FILTER_VALIDATE_BOOLEAN)) {
                                    return true;
                                }
                            }

                            return false;
                        });
                    }
                }

                if ($isServiceOnly) {
                    $field->hidden(fn (Get $get): bool => ($get('store_mode') ?: 'service') === 'retail');
                } elseif ($isRetailToggleOnly) {
                    $field->hidden(fn (Get $get): bool => ($get('store_mode') ?: 'service') !== 'retail');
                }

                $groupComponents[] = $field;
            }

            $groupSection = Section::make($meta['label'])
                ->description($meta['description'])
                ->icon($meta['icon'])
                ->columnSpanFull()
                ->compact()
                ->columns(3)
                ->headerActions([
                    Action::make('enableCustomGroup_' . $groupKey)
                        ->label('Aktifkan Modul')
                        ->icon('heroicon-o-check-circle')
                        ->size('xs')
                        ->action(function (Set $set, Get $get) use ($groupCases): void {
                            $isRetail = ($get('store_mode') ?: 'service') === 'retail';
                            foreach ($groupCases as $case) {
                                if ($isRetail && $case->isServiceOnly()) {
                                    continue;
                                }
                                $cursor = $case->parentFeature();
                                while ($cursor !== null) {
                                    $set('custom_features.' . $cursor->value, true);
                                    $cursor = $cursor->parentFeature();
                                }
                                $set('custom_features.' . $case->value, $case->getType() === 'limit' ? 'unlimited' : true);
                            }
                        }),
                    Action::make('disableCustomGroup_' . $groupKey)
                        ->label('Nonaktifkan Modul')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->size('xs')
                        ->action(function (Set $set, Get $get) use ($groupCases): void {
                            $isRetail = ($get('store_mode') ?: 'service') === 'retail';
                            foreach ($groupCases as $case) {
                                if (! $isRetail && $case->isRetailToggleOnly()) {
                                    $set('custom_features.' . $case->value, true);
                                    continue;
                                }
                                $set('custom_features.' . $case->value, $case->getType() === 'limit' ? '0' : false);
                                foreach ($case->dependentFeatures() as $dep) {
                                    $set('custom_features.' . $dep->value, false);
                                }
                            }
                        }),
                ])
                ->schema($groupComponents);

            if ($groupKey === 'repair') {
                $groupSection->hidden(fn (Get $get): bool => ($get('store_mode') ?: 'service') === 'retail');
            }

            $components[] = $groupSection;
        }

        return $components;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('business_name')
                    ->required()
                    ->maxLength(255)
                    ->unique('tenants', 'business_name', ignoreRecord: true)
                    ->label('Business Name')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, $state, Set $set, Get $get) {
                        // Hanya otomatis generate pada saat create dan jika domain masih kosong
                        if ($operation === 'create' && empty($get('domain.domain'))) {
                            $slug = \Illuminate\Support\Str::slug($state);
                            $baseDomain = config('tenancy.tenant_base_domain')
                                ?? collect(config('tenancy.central_domains', []))->first(fn($d) => !in_array($d, ['127.0.0.1', 'localhost']))
                                ?? 'schienetren.test';
                            $set('domain.domain', $slug . '.' . $baseDomain);
                        }
                    }),

                Fieldset::make('Domains')
                    ->relationship('domain')
                    ->schema([
                        TextInput::make('domain')
                            ->label('Domain/Subdomain')
                            ->unique('domains', 'domain', ignoreRecord: true)
                            ->placeholder('Contoh: tokosaya.' . (config('tenancy.tenant_base_domain') ?? collect(config('tenancy.central_domains', []))->first(fn($d) => !in_array($d, ['127.0.0.1', 'localhost'])) ?? 'schienetren.test'))
                            ->regex('/^[a-zA-Z0-9.\-]+$/')
                            ->validationMessages([
                                'regex' => 'Format domain tidak valid. Hanya boleh menggunakan huruf, angka, titik, dan strip (-). Tanpa spasi.',
                            ])
                            ->required()
                    ]),
                Select::make('user_id')
                    ->label('User Owner Tenant')
                    ->relationship('user', 'name')
                    ->default(fn () => Auth::id())
                    ->required()
                    ->live()
                    ->visible(fn () => User::isBypassSubscriptionUser(Auth::user()))
                    ->preload()
                    ->searchable(),
                // TextInput::make('domain')
                //     ->label('Domain/Subdomain')
                //     ->unique('domains', 'domain')
                //     ->placeholder('contoh: mylaundry.test')
                //     ->helperText('Gunakan subdomain tenant, misal: tenant1.saaslaundry.test'),


                Select::make('subscription_id')
                    ->label('Active Subscription')
                    ->relationship(
                        'subscription',
                        'id',
                        modifyQueryUsing: function (Builder $query, Get $get) {
                            $query->with(['user', 'plan']);
                        },
                    )
                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->user?->name} - {$record->plan?->name}")
                    ->live()
                    ->nullable()
                    ->required(fn (Get $get): bool => !self::ownerCanBypassSubscription($get('user_id')))
                    ->helperText(fn (Get $get): string => self::ownerCanBypassSubscription($get('user_id'))
                        ? 'Opsional untuk role pada central_bypass_roles. Jika dikosongkan, fitur dapat diatur secara manual di bawah.'
                        : 'Wajib dipilih karena akun pemilik tenant tidak termasuk role pengecualian (central_bypass_roles).')
                    ->searchable()
                    ->preload(),
                
                Toggle::make('is_active')
                    ->default(true)
                    ->required(),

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
                        ? 'PERHATIAN: Jenis bisnis menentukan struktur menu, dashboard, dan alur aplikasi tenant. Pilihan ini bersifat PERMANEN dan tidak dapat diubah setelah bisnis dibuat.'
                        : 'Mode toko bersifat permanen dan terkunci sejak bisnis dibuat (tidak dapat diubah termasuk oleh Super Admin).')
                    ->columnSpanFull(),

                Section::make('Konfigurasi Fitur Manual (Tanpa Subscription)')
                    ->columnSpanFull()
                    ->description('Atur fitur dan batas kuota secara manual untuk tenant tanpa subscription. Default semua fitur aktif dan kuota unlimited.')
                    ->visible(fn (Get $get): bool => empty($get('subscription_id')) && self::ownerCanBypassSubscription($get('user_id')))
                    ->headerActions([
                        Action::make('enableAllCustomFeatures')
                            ->label('Aktifkan Semua')
                            ->icon('heroicon-o-check-circle')
                            ->action(function (Set $set, Get $get) {
                                $isRetail = ($get('store_mode') ?: 'service') === 'retail';
                                foreach (TenantManagerService::getManagedTenantFeatures() as $case) {
                                    if ($isRetail && $case->isServiceOnly()) {
                                        $set(
                                            'custom_features.' . $case->value,
                                            $case->getType() === 'limit' ? '0' : false
                                        );
                                        continue;
                                    }

                                    $set(
                                        'custom_features.' . $case->value,
                                        $case->getType() === 'limit' ? 'unlimited' : true
                                    );
                                }
                            }),
                        Action::make('disableAllCustomFeatures')
                            ->label('Matikan Semua')
                            ->icon('heroicon-o-x-circle')
                            ->color('danger')
                            ->action(function (Set $set, Get $get) {
                                $isRetail = ($get('store_mode') ?: 'service') === 'retail';
                                foreach (TenantManagerService::getManagedTenantFeatures() as $case) {
                                    if (! $isRetail && $case->isRetailToggleOnly()) {
                                        $set('custom_features.' . $case->value, true);
                                        continue;
                                    }
                                    $set(
                                        'custom_features.' . $case->value,
                                        $case->getType() === 'limit' ? '0' : false
                                    );
                                }
                            }),
                    ])
                    ->columns(3)
                    ->schema(self::buildManualFeatureComponents()),

                Section::make('Addon dan Feature Aktif')
                    ->columnSpanFull()
                    ->visible(fn ($record, Get $get): bool => $record !== null && !empty($get('subscription_id')))
                    ->description('Daftar fitur tambahan dan limit fitur yang sedang aktif pada bisnis ini.')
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
                            ->columns(2),


                        RepeatableEntry::make('tenantFeatureLimits')
                            ->hiddenLabel()
                            ->state(function ($record) {
                                if (!$record) return [];
                                
                                try {
                                    return $record->run(function () {
                                        if (!\Illuminate\Support\Facades\Schema::hasTable('tenant_feature_limits')) {
                                            return [];
                                        }
                                        // Ambil data dan ubah menjadi array of array agar bisa dibaca oleh Infolist
                                        return DB::table('tenant_feature_limits')
                                            ->get()
                                            ->map(fn($item) => (array) $item)
                                            ->toArray();
                                    });
                                } catch (\Exception $e) {
                                    return [];
                                }
                            })
                            ->schema([
                                TextEntry::make('feature_code')
                                    ->label('Feature Code')
                                    ->weight('bold'),
                                TextEntry::make('feature_type')
                                    ->label('Type'),
                                TextEntry::make('max_value')
                                    ->label('Max Value')
                                    ->badge()
                                    ->color('primary'),
                                TextEntry::make('is_expired')
                                    ->label('Expired?')
                                    ->formatStateUsing(fn ($state) => $state ? 'Yes' : 'No')
                                    ->badge()
                                    ->color(fn ($state) => $state ? 'danger' : 'success'),
                            ])
                            ->columns(4)
                    ]),
            ]);
    }
}
