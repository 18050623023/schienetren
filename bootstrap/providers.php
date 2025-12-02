<?php


return [
    App\Providers\AppServiceProvider::class,
    // App\Providers\DebugByMe::class,
    App\Providers\Filament\AdminPanelProvider::class,
    App\Providers\Filament\TenantPanelProvider::class,
    App\Providers\FortifyServiceProvider::class,
    App\Providers\PolicyServiceProvider::class,
    App\Providers\TenancyServiceProvider::class,
    Spatie\Permission\PermissionServiceProvider::class,
];
