<?php

return [
    App\Providers\TenancyServiceProvider::class,
    App\Providers\AppServiceProvider::class,
    App\Providers\DebugByMe::class,
    App\Providers\Filament\AdminPanelProvider::class,
    App\Providers\Filament\TenantPanelProvider::class,
    App\Providers\FortifyServiceProvider::class,
    Spatie\Permission\PermissionServiceProvider::class,
];
