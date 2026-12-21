<?php

namespace App\Services;

use App\Enums\TenantFeature;
use App\Jobs\SetupTenant;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Cms\LandingTemplateResolver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TenantManagerService
{
    /**
     * Daftar fitur yang dikelola di level tenant (tidak termasuk kuota jumlah tenant di central).
     *
     * @return list<TenantFeature>
     */
    public static function getManagedTenantFeatures(): array
    {
        return array_values(array_filter(
            TenantFeature::cases(),
            fn (TenantFeature $case) => $case !== TenantFeature::TENANT
        ));
    }

    /**
     * Nilai default fitur untuk tenant tanpa subscription (role pada central_bypass_roles):
     * semua fitur boolean ON dan semua limit unlimited.
     *
     * @return array<string, bool|string>
     */
    public static function getDefaultBypassFeatures(): array
    {
        $defaults = [];
        foreach (self::getManagedTenantFeatures() as $case) {
            $defaults[$case->value] = $case->getType() === 'limit' ? 'unlimited' : true;
        }

        return $defaults;
    }

    /**
     * Ambil state fitur saat ini dari DB tenant untuk mengisi form konfigurasi manual.
     *
     * @return array<string, bool|string>
     */
    public static function getTenantFeatureFormState(Tenant $tenant): array
    {
        $defaults = self::getDefaultBypassFeatures();

        try {
            return $tenant->run(function () use ($defaults) {
                if (! Schema::hasTable('tenant_feature_limits')) {
                    return $defaults;
                }

                $rows = DB::table('tenant_feature_limits')->get()->keyBy('feature_code');
                if ($rows->isEmpty()) {
                    return $defaults;
                }

                $state = [];
                foreach (self::getManagedTenantFeatures() as $case) {
                    $code = $case->value;
                    $row = $rows->get($code);

                    if ($case->getType() === 'limit') {
                        if (! $row) {
                            $state[$code] = '0';
                        } elseif ($row->max_value === null || $row->max_value === '' || $row->max_value === '-1') {
                            $state[$code] = 'unlimited';
                        } else {
                            $state[$code] = (string) $row->max_value;
                        }
                    } else {
                        $state[$code] = $row ? ($row->max_value == 1 || $row->max_value === 'true') : false;
                    }
                }

                return $state;
            });
        } catch (\Throwable $e) {
            return $defaults;
        }
    }

    /**
     * Membuat tenant baru dan menjalankan job setup
     *
     * @throws \Exception
     */
    public static function createTenant(array $data): Tenant
    {
        $customFeatures = $data['custom_features'] ?? null;
        unset($data['custom_features']);

        // 1. Generate ID jika kosong
        if (empty($data['id'])) {
            $data['id'] = Str::slug($data['business_name']);
        }

        // 1b. Normalisasi dan validasi mode toko (permanen sejak dibuat)
        $storeMode = $data['store_mode'] ?? 'service';
        if (! in_array($storeMode, ['service', 'retail'], true)) {
            throw new \InvalidArgumentException(__('Invalid store mode: :mode.', ['mode' => $storeMode]));
        }
        $data['store_mode'] = $storeMode;

        // 2. Cek apakah database sudah terdaftar
        if (function_exists('checkTenantDatabase') && checkTenantDatabase($data['id'])) {
            throw new \Exception(__('Database is already registered.'));
        }

        // 3. Set user_id jika kosong atau bukan role bypass
        $authUser = Auth::user();
        if (empty($data['user_id']) && $authUser) {
            $data['user_id'] = Auth::id();
        } elseif ($authUser && ! User::isBypassSubscriptionUser($authUser)) {
            $data['user_id'] = Auth::id();
        }

        // 3b. Hanya role bypass (Admin Central) yang boleh menetapkan template landing page kustom
        if ($authUser && ! User::isBypassSubscriptionUser($authUser)) {
            $data['landing_template'] = LandingTemplateResolver::DEFAULT_TEMPLATE;
        } elseif (array_key_exists('landing_template', $data)) {
            $data['landing_template'] = LandingTemplateResolver::normalizeTemplate($data['landing_template']);
        }

        // 4. Pastikan akun selain central_bypass_roles wajib memiliki subscription aktif
        $owner = ! empty($data['user_id']) ? User::find($data['user_id']) : null;
        if (empty($data['subscription_id']) && ! $owner?->canBypassSubscription()) {
            throw new \Exception(__('The tenant owner account must have an active subscription.'));
        }

        // 5. Buat record Tenant
        $tenant = Tenant::create($data);
        $manualFeatures = empty($data['subscription_id']) && is_array($customFeatures) ? $customFeatures : null;

        // 6. Sinkronisasi fitur segera jika DB tenant sudah termigrasi (agar tidak bergantung pada queue worker)
        $isSynced = self::syncTenantFeaturesIfReady($tenant, $manualFeatures);

        // 7. Dispatch job setup tenant hanya jika migrasi/setup belum berjalan secara sinkron
        if (! $isSynced) {
            self::setupNewTenant($tenant, $manualFeatures);
        }

        return $tenant;
    }

    /**
     * Sinkronisasi fitur tenant segera bila tabel tenant_feature_limits sudah tersedia.
     */
    public static function syncTenantFeaturesIfReady(Tenant $tenant, ?array $customFeatures = null): bool
    {
        $hasTable = false;
        try {
            $hasTable = $tenant->run(fn () => Schema::hasTable('tenant_feature_limits'));
        } catch (\Throwable $e) {
            return false;
        }

        if (! $hasTable) {
            return false;
        }

        if ($tenant->subscription_id) {
            $subscription = Subscription::find($tenant->subscription_id);
            if ($subscription) {
                self::syncSubscriptionFeatures($subscription);
            }
        } elseif ($tenant->user?->canBypassSubscription()) {
            self::syncCustomFeatures(
                $tenant,
                $customFeatures ?? self::getDefaultBypassFeatures()
            );
        }

        return true;
    }

    /**
     * Setup tenant baru di background (Migrasi dll)
     */
    public static function setupNewTenant(Tenant $tenant, ?array $customFeatures = null)
    {
        SetupTenant::dispatch($tenant, $customFeatures);
    }

    /**
     * Sinkronkan fitur manual (tanpa subscription) untuk tenant milik role bypass ke tenant_feature_limits.
     *
     * @param  array<string, mixed>  $customFeatures
     */
    public static function syncCustomFeatures(Tenant $tenant, array $customFeatures): void
    {
        $defaults = self::getDefaultBypassFeatures();
        $mergedFeatures = [];

        foreach (self::getManagedTenantFeatures() as $case) {
            $code = $case->value;
            $type = $case->getType();
            $rawValue = array_key_exists($code, $customFeatures)
                ? $customFeatures[$code]
                : $defaults[$code];

            if ($type === 'boolean') {
                $value = in_array($rawValue, [true, 1, '1', 'true', 'on'], true);
            } else {
                $trimmed = is_string($rawValue) ? strtolower(trim($rawValue)) : $rawValue;
                if ($trimmed === null || $trimmed === '' || $trimmed === 'unlimited' || $trimmed === '-1' || $trimmed === -1) {
                    $value = 'unlimited';
                } else {
                    $value = (string) max(0, (int) $trimmed);
                }
            }

            $mergedFeatures[$code] = [
                'type' => $type,
                'value' => $value,
            ];
        }

        self::writeFeatureLimits($tenant, $mergedFeatures);
    }

    /**
     * Tulis ulang tabel tenant_feature_limits di database tenant.
     *
     * @param  array<string, array{type: string, value: mixed}>  $mergedFeatures
     */
    protected static function writeFeatureLimits(Tenant $tenant, array $mergedFeatures): void
    {
        // Pada tenant mode ritel, fitur khusus servis otomatis dinonaktifkan (0)
        // tanpa mengubah kolom tenants.store_mode yang bersifat permanen.
        if (($tenant->store_mode ?? 'service') === 'retail') {
            foreach (TenantFeature::serviceOnlyCases() as $serviceCase) {
                $code = $serviceCase->value;
                $mergedFeatures[$code] = [
                    'type' => $mergedFeatures[$code]['type'] ?? $serviceCase->getType(),
                    'value' => $serviceCase->getType() === 'limit' ? '0' : false,
                ];
            }
        } else {
            // Pada mode servis/non-ritel, fitur yang toggle-nya khusus ritel (misal CLIENT) selalu wajib aktif
            foreach (TenantFeature::retailToggleOnlyCases() as $retailToggleCase) {
                $code = $retailToggleCase->value;
                $mergedFeatures[$code] = [
                    'type' => $mergedFeatures[$code]['type'] ?? $retailToggleCase->getType(),
                    'value' => true,
                ];
            }
        }

        $tenant->run(function () use ($mergedFeatures) {
            DB::transaction(function () use ($mergedFeatures) {
                DB::table('tenant_feature_limits')->delete();

                $insertData = [];
                $now = now();

                foreach ($mergedFeatures as $code => $data) {
                    $finalValue = $data['value'];
                    if ($data['type'] === 'boolean') {
                        $finalValue = $finalValue ? '1' : '0';
                    }

                    $insertData[] = [
                        'feature_code' => $code,
                        'feature_type' => $data['type'],
                        'max_value' => (string) $finalValue,
                        'is_expired' => false,
                        'synced_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if (! empty($insertData)) {
                    DB::table('tenant_feature_limits')->insert($insertData);
                }
            });
        });

        Tenant::flushFeatureCache();
    }

    /**
     * Sinkronkan fitur dari Subscription dan Addon ke tabel tenant_feature_limits
     */
    public static function syncSubscriptionFeatures(Subscription $subscription)
    {
        // 1. Ambil semua Tenant yang terikat pada subscription ini
        $tenants = Tenant::where('subscription_id', $subscription->id)->get();

        if ($tenants->isEmpty()) {
            return;
        }

        // 2. Kumpulkan Fitur Paket Dasar
        // Base features are shared across all tenants of this subscription
        $planFeatures = $subscription->plan->planFeatures()->with('feature')->get();

        $baseFeatures = [];
        foreach ($planFeatures as $pf) {
            if ($pf->feature) {
                $baseFeatures[$pf->feature->code] = [
                    'type' => $pf->feature->type,
                    'value' => $pf->value,
                ];
            }
        }
        // 2b. Ensure all enum features are present with default values
        foreach (TenantFeature::cases() as $enumCase) {
            $code = $enumCase->value;
            if (! isset($baseFeatures[$code])) {
                $baseFeatures[$code] = [
                    'type' => $enumCase->getType(),
                    'value' => $enumCase->getDefaultValue(),
                ];
            }
        }

        // 3. Looping setiap tenant untuk memasukkan fitur dasar + addon spesifik tenant
        foreach ($tenants as $tenant) {
            $mergedFeatures = $baseFeatures; // clone base features for this tenant

            // Kumpulkan Fitur Addon khusus untuk tenant ini yang sedang aktif
            $addons = $subscription->subscriptionAddons()
                ->where('tenant_id', $tenant->id)
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>=', now())
                ->with('addon.addonFeatures.feature')
                ->get();

            foreach ($addons as $addonItem) {
                if (! $addonItem->addon) {
                    continue;
                }

                $qty = $addonItem->qty;

                foreach ($addonItem->addon->addonFeatures as $addonFeature) {
                    if (! $addonFeature->feature) {
                        continue;
                    }

                    $code = $addonFeature->feature->code;
                    $type = $addonFeature->feature->type;
                    $value = $addonFeature->value;

                    if (! isset($mergedFeatures[$code])) {
                        $mergedFeatures[$code] = [
                            'type' => $type,
                            'value' => $type === 'limit' ? 0 : false,
                        ];
                    }

                    // Gabungkan
                    if ($type === 'limit') {
                        // Jumlahkan limit (Value dari addon * kuantitas)
                        $numericValue = (float) $value;
                        $mergedFeatures[$code]['value'] = (float) $mergedFeatures[$code]['value'] + ($numericValue * $qty);
                    } elseif ($type === 'boolean') {
                        // Jika true, maka OR true
                        $boolValue = in_array($value, [true, 'true', '1', 1], true);
                        if ($boolValue) {
                            $mergedFeatures[$code]['value'] = true;
                        }
                    }
                }
            }

            // 4. Simpan ke DB Tenant
            self::writeFeatureLimits($tenant, $mergedFeatures);
        }
    }
}
