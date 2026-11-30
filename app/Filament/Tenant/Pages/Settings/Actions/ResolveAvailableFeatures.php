<?php

namespace App\Filament\Tenant\Pages\Settings\Actions;

use App\Enums\TenantFeature;
use App\Models\Tenant\FeatureLimit;
use App\Models\Tenant\FeatureToggle;
use Illuminate\Support\Collection;

class ResolveAvailableFeatures
{
    /**
     * Ambil daftar fitur dari tenant_feature_limits yang benar-benar tersedia dari Central
     * dan kompatibel dengan store_mode tenant saat ini.
     */
    public function execute(): Collection
    {
        try {
            $limits = FeatureLimit::where('is_expired', false)->get();
        } catch (\Throwable) {
            return collect();
        }

        return $limits->filter(function (FeatureLimit $limit): bool {
            $enum = TenantFeature::tryFrom($limit->feature_code);
            if (tenant_is_retail() && $enum?->isServiceOnly()) {
                return false;
            }
            if (! tenant_is_retail() && $enum?->isRetailToggleOnly()) {
                return false;
            }

            $raw = strtolower(trim((string) ($limit->max_value ?? '')));
            if ($limit->feature_type === 'boolean') {
                return in_array($raw, ['1', 'true'], true);
            }

            return ! in_array($raw, ['0', 'false'], true);
        })->values();
    }

    /**
     * Muat state toggle aktif/nonaktif untuk tiap fitur yang tersedia (default true).
     */
    public function toggleDefaults(Collection $featureLimits): array
    {
        if ($featureLimits->isEmpty()) {
            return [];
        }

        try {
            $featureToggles = FeatureToggle::pluck('is_enabled', 'feature_code')->toArray();
        } catch (\Throwable) {
            $featureToggles = [];
        }

        $defaults = [];
        foreach ($featureLimits as $limit) {
            $defaults['feature_toggle_' . $limit->feature_code] = $featureToggles[$limit->feature_code] ?? true;
        }

        return $defaults;
    }
}
