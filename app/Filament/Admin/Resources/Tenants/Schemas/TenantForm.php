<?php

namespace App\Filament\Admin\Resources\Tenants\Schemas;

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
use Filament\Forms\Components\Placeholder;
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
        $components = [];

        foreach (TenantManagerService::getManagedTenantFeatures() as $case) {
            $fieldName = 'custom_features.' . $case->value;

            if ($case->getType() === 'limit') {
                $components[] = TextInput::make($fieldName)
                    ->label($case->getLabel())
                    ->default('unlimited')
                    ->placeholder('unlimited atau angka')
                    ->helperText('Isi angka kuota, 0 untuk non-aktif, atau "unlimited".');
            } else {
                $components[] = Toggle::make($fieldName)
                    ->label($case->getLabel())
                    ->default(true);
            }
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

                Section::make('Konfigurasi Fitur Manual (Tanpa Subscription)')
                    ->columnSpanFull()
                    ->description('Atur fitur dan batas kuota secara manual untuk tenant tanpa subscription. Default semua fitur aktif dan kuota unlimited.')
                    ->visible(fn (Get $get): bool => empty($get('subscription_id')) && self::ownerCanBypassSubscription($get('user_id')))
                    ->headerActions([
                        Action::make('enableAllCustomFeatures')
                            ->label('Aktifkan Semua')
                            ->icon('heroicon-o-check-circle')
                            ->action(function (Set $set) {
                                foreach (TenantManagerService::getManagedTenantFeatures() as $case) {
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
                            ->action(function (Set $set) {
                                foreach (TenantManagerService::getManagedTenantFeatures() as $case) {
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
