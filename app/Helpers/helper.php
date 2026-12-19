<?php

use App\Models\Setting;
use Filament\Support\Colors\Color;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

if (! function_exists('tenant_model')) {
    function tenant_model(string $class, string $guard = 'web')
    {
        // Cek apakah tenancy sedang aktif
        if ($guard == 'tenant' || tenant()) {
            $tenantClass = "App\\Models\\Tenant\\{$class}";

            if (class_exists($tenantClass)) {
                return new $tenantClass;
            }
        }

        // Jika tidak aktif tenancy, atau kelas tenant tidak ada
        $centralClass = "App\\Models\\{$class}";

        return new $centralClass;
    }
}

if (! function_exists('checkTenantDatabase')) {
    function checkTenantDatabase($id)
    {
        $dbName = 'tenant__'.$id;

        $databases = DB::select('SHOW DATABASES');

        foreach ($databases as $db) {
            if ($db->Database === $dbName) {
                return true;
            }
        }

        return false;
    }
}

if (! function_exists('tenant_store_mode')) {
    function tenant_store_mode(): string
    {
        if (! tenant()) {
            return 'service';
        }

        $mode = tenant('store_mode');

        return in_array($mode, ['service', 'retail'], true) ? $mode : 'service';
    }
}

if (! function_exists('tenant_is_retail')) {
    function tenant_is_retail(): bool
    {
        return tenant_store_mode() === 'retail';
    }
}

if (! function_exists('tenant_has_service_module')) {
    function tenant_has_service_module(): bool
    {
        return ! tenant_is_retail();
    }
}

// get tenant settings (L1 static per-request + L2 Laravel Cache per-tenant)
if (! function_exists('settingTenant')) {
    function settingTenant($key, $default = null, bool $fresh = false)
    {
        static $settingsCache = [];

        if (! tenant()) {
            return $default;
        }

        $tenantId = (string) tenant('id');
        $cacheKey = 'tenant_settings_map:'.$tenantId;

        if ($fresh) {
            unset($settingsCache[$tenantId]);
            try {
                // Pakai Cache::store() agar melewati wrapper tagging CacheTenancyBootstrapper (tidak didukung driver database/file)
                Cache::store()->forget($cacheKey);
            } catch (Throwable) {
            }

            if ($key === null || $key === '') {
                return $default;
            }
        }

        if (! isset($settingsCache[$tenantId])) {
            try {
                $settingsCache[$tenantId] = Cache::store()->remember($cacheKey, 3600, function (): array {
                    return App\Models\Tenant\Setting::query()->pluck('value', 'key')->all();
                });
            } catch (Throwable) {
                try {
                    $settingsCache[$tenantId] = App\Models\Tenant\Setting::query()->pluck('value', 'key')->all();
                } catch (Throwable) {
                    return $default;
                }
            }
        }

        return array_key_exists($key, $settingsCache[$tenantId])
            ? ($settingsCache[$tenantId][$key] ?? $default)
            : $default;
    }
}

if (! function_exists('normalize_filament_color')) {
    /**
     * Validasi nilai warna CSS (hex/rgb/hsl/oklch) agar aman dipakai Filament::generatePalette().
     */
    function normalize_filament_color(?string $rawColor): ?string
    {
        $color = trim((string) $rawColor);
        if ($color === '' || ! preg_match('/^(#[0-9a-fA-F]{3,8}|(rgb|rgba|hsl|hsla|oklch)\([0-9.,%\s\/-]+\))$/', $color)) {
            return null;
        }

        try {
            Color::generatePalette($color);

            return $color;
        } catch (Throwable) {
            return null;
        }
    }
}

if (! function_exists('tenant_primary_color')) {
    function tenant_primary_color(): ?string
    {
        if (! tenant()) {
            return null;
        }

        return normalize_filament_color(settingTenant('color_primary', ''));
    }
}

if (! function_exists('portal_primary_color')) {
    /**
     * Warna utama Panel Portal dari General Settings Central (fallback ke Color::Purple).
     *
     * @return string|array<int, string>
     */
    function portal_primary_color(): string|array
    {
        return normalize_filament_color(settingCentral('portal_primary_color', '')) ?? Color::Purple;
    }
}

if (! function_exists('admin_primary_color')) {
    /**
     * Warna utama Panel Admin Central dari General Settings Central (fallback ke Color::Green).
     *
     * @return string|array<int, string>
     */
    function admin_primary_color(): string|array
    {
        return normalize_filament_color(settingCentral('admin_primary_color', '')) ?? Color::Green;
    }
}

if (! function_exists('tenant_primary_palette')) {
    /**
     * @return array<int, string>
     */
    function tenant_primary_palette(): array
    {
        $color = tenant_primary_color();

        if ($color !== null) {
            return Color::generatePalette($color);
        }

        return array_map(
            fn ($shade) => is_string($shade) ? Color::convertToOklch($shade) : $shade,
            Color::Amber,
        );
    }
}

if (! function_exists('tenant_brand_logo_url')) {
    function tenant_brand_logo_url(): ?string
    {
        if (! tenant()) {
            return null;
        }

        $logo = trim((string) settingTenant('brand_logo', ''));
        if ($logo === '') {
            return null;
        }

        if (str_starts_with($logo, 'http://') || str_starts_with($logo, 'https://')) {
            return $logo;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($logo)) {
            return null;
        }

        $url = tenant_asset($logo);
        try {
            $mtime = $disk->lastModified($logo);

            return $url.(str_contains($url, '?') ? '&' : '?').'v='.$mtime;
        } catch (Throwable) {
            return $url;
        }
    }
}

// get central settings (L1 static per-request + L2 Laravel Cache)
if (! function_exists('settingCentral')) {
    function settingCentral($key, $default = null, bool $fresh = false)
    {
        static $settingsCache = null;
        $cacheKey = 'central_settings_map';

        if ($fresh) {
            $settingsCache = null;
            try {
                // Pakai Cache::store() agar tetap aman saat dipanggil dari dalam konteks tenant
                Cache::store()->forget($cacheKey);
            } catch (Throwable) {
            }

            if ($key === null || $key === '') {
                return $default;
            }
        }

        if ($settingsCache === null) {
            try {
                $settingsCache = Cache::store()->remember($cacheKey, 3600, function (): array {
                    return Setting::query()->pluck('value', 'key')->all();
                });
            } catch (Throwable) {
                try {
                    $settingsCache = Setting::query()->pluck('value', 'key')->all();
                } catch (Throwable) {
                    return $default;
                }
            }
        }

        return array_key_exists($key, $settingsCache)
            ? ($settingsCache[$key] ?? $default)
            : $default;
    }
}
