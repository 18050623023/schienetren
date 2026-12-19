<?php

namespace App\Filament\Tenant\Pages\Settings\Actions;

use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\Setting;
use App\Services\TenantLandingPageService;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Storage;

class SaveTenantSettings
{
    private const LANDING_UPLOAD_KEYS = ['logo_dark', 'logo_light', 'hero_image'];

    public function execute(array $data): void
    {
        $oldLogo = Setting::where('key', 'brand_logo')->first()?->value;
        $newLogo = $data['brand_logo'] ?? null;

        $oldLandingSettings = Setting::where('key', TenantLandingPageService::LANDING_SETTINGS_KEY)->first()?->value;
        $oldLandingSettings = is_array($oldLandingSettings) ? $oldLandingSettings : [];
        $hasLandingSettingsPayload = array_key_exists(TenantLandingPageService::LANDING_SETTINGS_KEY, $data)
            && is_array($data[TenantLandingPageService::LANDING_SETTINGS_KEY]);

        foreach ($data as $key => $value) {
            if (str_starts_with($key, 'feature_toggle_')) {
                $featureCode = substr($key, strlen('feature_toggle_'));

                // Simpan state on/off tenant secara mandiri
                FeatureToggle::updateOrCreate(
                    ['feature_code' => $featureCode],
                    ['is_enabled' => $value]
                );
            } else {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => $value]
                );
            }
        }

        if (is_string($oldLogo) && $oldLogo !== '' && $oldLogo !== $newLogo && Storage::disk('public')->exists($oldLogo)) {
            Storage::disk('public')->delete($oldLogo);
        }

        // Hapus aset gambar landing page lama yang sudah diganti atau dikosongkan
        if ($hasLandingSettingsPayload) {
            $newLandingSettings = $data[TenantLandingPageService::LANDING_SETTINGS_KEY];
            foreach (self::LANDING_UPLOAD_KEYS as $assetKey) {
                $oldPath = $oldLandingSettings[$assetKey] ?? null;
                $newPath = $newLandingSettings[$assetKey] ?? null;

                if (is_string($oldPath) && $oldPath !== '' && $oldPath !== $newPath && Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
        }

        settingTenant('brand_logo', null, true);
        settingTenant('default_locale', null, true);
        settingTenant(TenantLandingPageService::LANDING_SETTINGS_KEY, null, true);

        if (tenancy()->initialized && tenancy()->tenant) {
            $cache = app(CacheRepository::class);
            $cache->forget('settings_tenant_'.tenancy()->tenant->id);
            TenantLandingPageService::forgetWhatsappQrCache(tenancy()->tenant);
        }
    }
}
