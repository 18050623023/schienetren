<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

Route::middleware([
    // InitializeTenancyByDomain::class,
    // PreventAccessFromCentralDomains::class,
    // 'web',
])
// ->domain('{tenant}.' . env('TENANCY_CENTRAL_DOMAIN'))
->group(function () {
    Route::get('/', function () {
        return 'This is your multi-tenant application. The id of the current tenant is ' . tenant('id');
    });

    Route::get('/debug-db', function () {
        $subdomain = request()->getHost();

        // Coba manual init tenancy
        // if (str_contains($subdomain, 'tenant')) { // Sesuaikan logika subdomain Anda
        //      // Ambil tenant sembarang untuk test
        //      $tenant = \App\Models\Tenant::first();
        //      tenancy()->initialize($tenant);
        // }

        $default = config('database.default');
        $userConnection = (new \App\Models\Tenant\User())->getConnection()->getName();

        // Coba Query
        try {
            // $count = \App\Models\User::count();
            $dbName = Illuminate\Support\Facades\DB::connection()->getDatabaseName();
        } catch (\Exception $e) {
            $dbName = $e->getMessage();
        }

        dd([
            'Subdomain' => $subdomain,
            'Tenancy Initialized?' => tenancy()->initialized,
            'Laravel Config Default' => $default,
            'User Model Connection' => $userConnection,
            'Actual DB Connected' => $dbName,
        ]);
    });
});
