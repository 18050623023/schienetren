<?php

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
