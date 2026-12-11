<?php

use App\Models\Setting;
use Filament\Support\Colors\Color;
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

// get tenant settings
if (! function_exists('settingTenant')) {
    function settingTenant($key, $default = null, bool $fresh = false)
    {
        static $settingsCache = [];

        if (! tenant()) {
            return $default;
        }

        $tenantId = (string) tenant('id');

        if ($fresh) {
            unset($settingsCache[$tenantId]);
        }

        if (isset($settingsCache[$tenantId]) && array_key_exists($key, $settingsCache[$tenantId])) {
            return $settingsCache[$tenantId][$key] ?? $default;
        }

        try {
            $setting = App\Models\Tenant\Setting::where('key', $key)->first();
        } catch (Throwable) {
            return $default;
        }

        $settingsCache[$tenantId][$key] = $setting ? $setting->value : null;

        return $settingsCache[$tenantId][$key] ?? $default;
    }
}

if (! function_exists('tenant_primary_color')) {
    function tenant_primary_color(): ?string
    {
        if (! tenant()) {
            return null;
        }

        $color = trim((string) settingTenant('color_primary', ''));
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

if (! function_exists('settingCentral')) {
    function settingCentral($key, $default = null, bool $fresh = false)
    {
        static $settingsCache = [];

        if ($fresh) {
            unset($settingsCache[$key]);
        }

        if (array_key_exists($key, $settingsCache)) {
            return $settingsCache[$key] ?? $default;
        }

        try {
            $setting = Setting::where('key', $key)->first();
        } catch (Throwable) {
            return $default;
        }

        $settingsCache[$key] = $setting ? $setting->value : null;

        return $settingsCache[$key] ?? $default;
    }
}
