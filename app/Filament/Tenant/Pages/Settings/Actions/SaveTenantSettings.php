<?php

namespace App\Filament\Tenant\Pages\Settings\Actions;

use App\Models\Tenant\FeatureToggle;
use App\Models\Tenant\Setting;
use App\Services\Cms\LandingSettingsService;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Storage;

class SaveTenantSettings
{
    public function execute(array $data): void
    {
        $oldLogo = Setting::where('key', 'brand_logo')->first()?->value;
        $newLogo = $data['brand_logo'] ?? null;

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

        settingTenant('brand_logo', null, true);
        settingTenant('default_locale', null, true);

        if (tenancy()->initialized && tenancy()->tenant) {
            $cache = app(CacheRepository::class);
            $cache->forget('settings_tenant_'.tenancy()->tenant->id);
            // Invalidate cache QR WhatsApp karena store_whatsapp / brand_name bisa ikut berubah di General Settings
            LandingSettingsService::forgetWhatsappQrCache(tenancy()->tenant);
        }
    }
}
