<?php

namespace App\Filament\Portal\Resources\Businesses\Schemas;

use App\Enums\TenantFeature;
use App\Models\User;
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
                    ->label('Activate Business')
                    ->onColor('success')
                    ->offColor('danger')
                    ->default(true)
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('business_name')
                    ->required()
                    ->maxLength(255)
                    ->unique('tenants', 'business_name', ignoreRecord: true)
                    ->label('Business Name')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (string $operation, $state, Set $set, Get $get) {
                        if ($operation === 'create' && empty($get('domain.domain'))) {
                            $slug = Str::slug($state);
                            $baseDomain = config('tenancy.tenant_base_domain')
                                ?? collect(config('tenancy.central_domains', []))->first(fn ($d) => ! in_array($d, ['127.0.0.1', 'localhost']))
                                ?? 'schienetren.test';
                            $set('domain.domain', $slug.'.'.$baseDomain);
                        }
                    }),

                Fieldset::make(__('Business Domain'))
                    ->columnSpan(2)
                    ->relationship('domain')
                    ->schema([
                        TextInput::make('domain')
                            ->label('Domain / Subdomain')
                            ->unique('domains', 'domain', ignoreRecord: true)
                            ->placeholder(__('Example: mystore.:domain', [
                                'domain' => config('tenancy.tenant_base_domain')
                                    ?? collect(config('tenancy.central_domains', []))->first(fn ($d) => ! in_array($d, ['127.0.0.1', 'localhost']))
                                    ?? 'schienetren.test',
                            ]))
                            ->regex('/^[a-zA-Z0-9.\-]+$/')
                            ->validationMessages([
                                'regex' => __('Invalid domain format. Only letters, numbers, dots, and hyphens (-) are allowed without spaces.'),
                            ])
                            ->required(),
                    ]),

                Select::make('store_mode')
                    ->label('Store Mode / Business Type')
                    ->options(fn (): array => [
                        'service' => __('Repair Service & Store'),
                        'retail' => __('Retail Store / Non-Repair (Products & POS)'),
                    ])
                    ->default('service')
                    ->required()
                    ->live()
                    ->disabled(fn (string $operation): bool => $operation !== 'create')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->helperText(fn (string $operation): string => $operation === 'create'
                        ? __('ATTENTION: Business type determines your menu structure, dashboard, and operational workflow. This selection is PERMANENT and cannot be changed after the business is created.')
                        : __('Store mode is permanent once the business is created and cannot be changed.'))
                    ->columnSpanFull(),

                TextEntry::make('plan_mode_warning')
                    ->hiddenLabel()
                    ->columnSpanFull()
                    ->visible(function (string $operation, Get $get): bool {
                        if ($operation !== 'create') {
                            return false;
                        }

                        $user = Auth::user();
                        if (! $user || User::isBypassSubscriptionUser($user)) {
                            return false;
                        }

                        $plan = $user->getActiveSubscription()?->plan;
                        if (! $plan) {
                            return false;
                        }

                        $mode = $get('store_mode') ?: 'service';
                        if ($mode === 'retail') {
                            $posVal = $plan->getFeatureValue(TenantFeature::POS);

                            return ! in_array($posVal, [true, 1, '1', 'true'], true);
                        }

                        $repairVal = strtolower(trim((string) ($plan->getFeatureValue(TenantFeature::MAX_MONTHLY_REPAIR) ?? '0')));

                        return in_array($repairVal, ['', '0', 'false'], true);
                    })
                    ->state(function (Get $get): HtmlString {
                        $mode = $get('store_mode') ?: 'service';
                        $message = $mode === 'retail'
                            ? __('Warning: Your current subscription plan does not include the <strong>Retail Point of Sale (POS)</strong> feature. POS is a core module for Retail Stores — you can upgrade your plan or purchase the POS addon to activate sales checkout.')
                            : __('Warning: Your current subscription plan has a quota of <strong>Max Monthly Repairs = 0</strong>. You need to upgrade your plan to create new repair tickets.');

                        return new HtmlString(
                            '<div class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-600/50 dark:bg-amber-950/40 dark:text-amber-200">'
                            .$message
                            .'</div>'
                        );
                    }),

                Section::make(__('Active Addons'))
                    ->columnSpanFull()
                    ->description(__('List of additional features currently active for this business.'))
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
                    ]),

            ]);
    }
}
