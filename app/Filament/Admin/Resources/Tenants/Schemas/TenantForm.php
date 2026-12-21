<?php

namespace App\Filament\Admin\Resources\Tenants\Schemas;

use App\Enums\TenantFeature;
use App\Models\User;
use App\Services\Cms\LandingTemplateResolver;
use App\Services\TenantManagerService;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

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
                        return ! filter_var($get('custom_features.pos'), FILTER_VALIDATE_BOOLEAN);
                    }

                    $repairQuota = strtolower(trim((string) ($get('custom_features.max_monthly_repair') ?? '')));

                    return in_array($repairQuota, ['0', 'false'], true);
                })
                ->state(function (Get $get): HtmlString {
                    $mode = $get('store_mode') ?: 'service';
                    $message = $mode === 'retail'
                        ? __('Warning: <strong>Retail POS Cashier (POS)</strong> is currently disabled. POS is the core module for Retail Stores — without POS, the sales cashier will not be available.')
                        : __('Warning: <strong>Max Monthly Repairs</strong> quota is set to <strong>0</strong>. A Service mode tenant will not be able to create new repair tickets.');

                    return new HtmlString(
                        '<div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-600/50 dark:bg-amber-950/40 dark:text-amber-200">'
                        .$message
                        .'</div>'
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
                    ->visible(fn (Get $get): bool => ! filter_var($get('custom_features.'.TenantFeature::EMPLOYEE->value), FILTER_VALIDATE_BOOLEAN))
                    ->state(fn (): HtmlString => new HtmlString(
                        '<div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-600/50 dark:bg-amber-950/40 dark:text-amber-200">'
                        .__('Notice: Disabling <strong>Employee Data</strong> will automatically disable all HR Lifecycle features (Attendance, Geofencing, Shifts, Holidays, Leave, and Payroll) as well as employee-based staff/technician assignments.')
                        .'</div>'
                    ));
            }

            foreach ($groupCases as $case) {
                $fieldName = 'custom_features.'.$case->value;
                $isServiceOnly = $case->isServiceOnly();
                $isRetailToggleOnly = $case->isRetailToggleOnly();

                if ($case->getType() === 'limit') {
                    $helperText = $isServiceOnly
                        ? __('Service & Repair mode only. Enter a quota number, 0 to disable, or "unlimited".')
                        : __('Enter a quota number, 0 to disable, or "unlimited".');

                    $field = TextInput::make($fieldName)
                        ->label($case->getLabel())
                        ->default('unlimited')
                        ->placeholder(__('unlimited or number'))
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
                        $field->helperText(__('Service & Repair mode only.'));
                    } elseif ($isRetailToggleOnly) {
                        $field->helperText(__('Retail Store mode only. Always enabled automatically in Service/Hybrid mode.'));
                    }

                    $dependents = $case->dependentFeatures();
                    if ($case === TenantFeature::POS || ! empty($dependents)) {
                        $field->live();
                    }

                    if (! empty($dependents)) {
                        $field->afterStateUpdated(function ($state, Set $set) use ($dependents): void {
                            if (! filter_var($state, FILTER_VALIDATE_BOOLEAN)) {
                                foreach ($dependents as $dep) {
                                    $set('custom_features.'.$dep->value, false);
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
                                if (! filter_var($get('custom_features.'.$ancestorCode), FILTER_VALIDATE_BOOLEAN)) {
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

            $groupSection = Section::make(__($meta['label']))
                ->description(__($meta['description']))
                ->icon($meta['icon'])
                ->columnSpanFull()
                ->compact()
                ->columns(3)
                ->headerActions([
                    Action::make('enableCustomGroup_'.$groupKey)
                        ->label(__('Enable Module'))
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
                                    $set('custom_features.'.$cursor->value, true);
                                    $cursor = $cursor->parentFeature();
                                }
                                $set('custom_features.'.$case->value, $case->getType() === 'limit' ? 'unlimited' : true);
                            }
                        }),
                    Action::make('disableCustomGroup_'.$groupKey)
                        ->label(__('Disable Module'))
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->size('xs')
                        ->action(function (Set $set, Get $get) use ($groupCases): void {
                            $isRetail = ($get('store_mode') ?: 'service') === 'retail';
                            foreach ($groupCases as $case) {
                                if (! $isRetail && $case->isRetailToggleOnly()) {
                                    $set('custom_features.'.$case->value, true);

                                    continue;
                                }
                                $set('custom_features.'.$case->value, $case->getType() === 'limit' ? '0' : false);
                                foreach ($case->dependentFeatures() as $dep) {
                                    $set('custom_features.'.$dep->value, false);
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
                            $slug = Str::slug($state);
                            $baseDomain = config('tenancy.tenant_base_domain')
                                ?? collect(config('tenancy.central_domains', []))->first(fn ($d) => ! in_array($d, ['127.0.0.1', 'localhost']))
                                ?? 'schienetren.test';
                            $set('domain.domain', $slug.'.'.$baseDomain);
                        }
                    }),

                Fieldset::make(__('Domains'))
                    ->relationship('domain')
                    ->schema([
                        TextInput::make('domain')
                            ->label('Domain/Subdomain')
                            ->unique('domains', 'domain', ignoreRecord: true)
                            ->placeholder(__('Example: :domain', ['domain' => 'mystore.'.(config('tenancy.tenant_base_domain') ?? collect(config('tenancy.central_domains', []))->first(fn ($d) => ! in_array($d, ['127.0.0.1', 'localhost'])) ?? 'schienetren.test')]))
                            ->regex('/^[a-zA-Z0-9.\-]+$/')
                            ->validationMessages([
                                'regex' => __('Invalid domain format. Only letters, numbers, dots, and hyphens (-) are allowed without spaces.'),
                            ])
                            ->required(),
                    ]),
                Select::make('user_id')
                    ->label('Tenant Owner')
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
                    ->required(fn (Get $get): bool => ! self::ownerCanBypassSubscription($get('user_id')))
                    ->helperText(fn (Get $get): string => self::ownerCanBypassSubscription($get('user_id'))
                        ? __('Optional for roles in central_bypass_roles. If left empty, features can be configured manually below.')
                        : __('Required because the tenant owner account is not in the bypass roles (central_bypass_roles).'))
                    ->searchable()
                    ->preload(),

                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)
                    ->required(),

                // Pemilihan template landing page eksklusif hanya tersedia untuk Admin Central (role bypass)
                Select::make('landing_template')
                    ->label(__('Landing Page Template'))
                    ->options(fn (): array => LandingTemplateResolver::templateOptions())
                    ->default(LandingTemplateResolver::DEFAULT_TEMPLATE)
                    ->required()
                    ->native(false)
                    ->visible(fn () => User::isBypassSubscriptionUser(Auth::user()))
                    ->helperText(__('Select the public landing page template for this tenant. Use Default for standard tenants.')),

                Select::make('store_mode')
                    ->label('Store Mode / Business Type')
                    ->options([
                        'service' => __('Service & Repair Store'),
                        'retail' => __('Retail Store / Non-Repair (Products & POS)'),
                    ])
                    ->default('service')
                    ->required()
                    ->live()
                    ->disabled(fn (string $operation): bool => $operation !== 'create')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->helperText(fn (string $operation): string => $operation === 'create'
                        ? __('WARNING: Business type determines the tenant menu structure, dashboard, and application workflow. This choice is PERMANENT and cannot be changed after the business is created.')
                        : __('Store mode is permanent and locked once the business is created (cannot be changed even by Super Admin).'))
                    ->columnSpanFull(),

                Section::make(__('Manual Feature Configuration (Without Subscription)'))
                    ->columnSpanFull()
                    ->description(__('Configure features and quota limits manually for tenants without a subscription. By default all features are enabled with unlimited quotas.'))
                    ->visible(fn (Get $get): bool => empty($get('subscription_id')) && self::ownerCanBypassSubscription($get('user_id')))
                    ->headerActions([
                        Action::make('enableAllCustomFeatures')
                            ->label(__('Enable All'))
                            ->icon('heroicon-o-check-circle')
                            ->action(function (Set $set, Get $get) {
                                $isRetail = ($get('store_mode') ?: 'service') === 'retail';
                                foreach (TenantManagerService::getManagedTenantFeatures() as $case) {
                                    if ($isRetail && $case->isServiceOnly()) {
                                        $set(
                                            'custom_features.'.$case->value,
                                            $case->getType() === 'limit' ? '0' : false
                                        );

                                        continue;
                                    }

                                    $set(
                                        'custom_features.'.$case->value,
                                        $case->getType() === 'limit' ? 'unlimited' : true
                                    );
                                }
                            }),
                        Action::make('disableAllCustomFeatures')
                            ->label(__('Disable All'))
                            ->icon('heroicon-o-x-circle')
                            ->color('danger')
                            ->action(function (Set $set, Get $get) {
                                $isRetail = ($get('store_mode') ?: 'service') === 'retail';
                                foreach (TenantManagerService::getManagedTenantFeatures() as $case) {
                                    if (! $isRetail && $case->isRetailToggleOnly()) {
                                        $set('custom_features.'.$case->value, true);

                                        continue;
                                    }
                                    $set(
                                        'custom_features.'.$case->value,
                                        $case->getType() === 'limit' ? '0' : false
                                    );
                                }
                            }),
                    ])
                    ->columns(3)
                    ->schema(self::buildManualFeatureComponents()),

                Section::make(__('Active Addons & Features'))
                    ->columnSpanFull()
                    ->visible(fn ($record, Get $get): bool => $record !== null && ! empty($get('subscription_id')))
                    ->description(__('List of active add-ons and feature limits for this business.'))
                    ->schema([
                        RepeatableEntry::make('subscriptionAddons') // Pastikan ada relasi subscriptionAddons() di model Tenant
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('addon.name')
                                    ->label('Addon Name')
                                    ->weight('bold'),
                                TextEntry::make('ends_at')
                                    ->label('Valid Until')
                                    ->date('d F Y')
                                    ->badge()
                                    ->color(fn ($state) => $state->isPast() ? 'danger' : 'success'),
                            ])
                            ->columns(2),

                        RepeatableEntry::make('tenantFeatureLimits')
                            ->hiddenLabel()
                            ->state(function ($record) {
                                if (! $record) {
                                    return [];
                                }

                                try {
                                    return $record->run(function () {
                                        if (! \Illuminate\Support\Facades\Schema::hasTable('tenant_feature_limits')) {
                                            return [];
                                        }

                                        // Ambil data dan ubah menjadi array of array agar bisa dibaca oleh Infolist
                                        return DB::table('tenant_feature_limits')
                                            ->get()
                                            ->map(fn ($item) => (array) $item)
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
                                    ->formatStateUsing(fn ($state) => $state ? __('Yes') : __('No'))
                                    ->badge()
                                    ->color(fn ($state) => $state ? 'danger' : 'success'),
                            ])
                            ->columns(4),
                    ]),
            ]);
    }
}
