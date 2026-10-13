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
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
    // 'web',
])
// ->domain(env('TENANCY_DOMAIN'))
->group(function () {
    Route::get('/', function () {
        return 'This is your multi-tenant application. The id of the current tenant is ' . tenant('id');
    });

    Route::get('/cek-status', App\Livewire\ClientRepairStatus::class)->name('client.repair.status')->middleware(['throttle:15,1']);
    
    Route::get('/repairs/{repair}/print', function (\App\Models\Tenant\Repair $repair) {
        abort_unless(auth('tenant')->user()?->can('view', $repair), 403);
        $repair->load(['client', 'branch', 'repairDevices.deviceType', 'repairDevices.repairItems', 'receivedBy']);
        return view('print.nota-pengambilan', compact('repair'));
    })->name('tenant.repairs.print')->middleware(['auth:tenant']);

    // Route::post('/switch-branch', function () {
    //     session(['current_branch_id' => request('branch_id')]);
    //     return back();
    // })->name('switch-branch')->middleware(['auth:tenant']);

});
