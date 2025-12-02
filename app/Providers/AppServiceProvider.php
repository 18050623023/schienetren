<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //Customize auth guard
        // \Illuminate\Support\Facades\Event::listen(\Filament\Events\ServingFilament::class, function ()
        // {
        //     if (\Filament\Facades\Filament::getCurrentPanel()?->getId() == 'tenant') {
        //         \Illuminate\Support\Facades\Auth::shouldUse('tenant');
        //     }
        //     // else {
        //     //     \Illuminate\Support\Facades\Auth::shouldUse('web');
        //     // }
        // });

        // Jika domain yang diakses adalah central domain, return null (bypass tenancy)
        \Stancl\Tenancy\Middleware\InitializeTenancyByDomain::$onFail = function ($exception, $request, $next) {
            if (in_array($request->getHost(), config('tenancy.central_domains'))) {
                return $next($request);
            }
            throw $exception;
        };
    }
}
