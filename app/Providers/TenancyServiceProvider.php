<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Stancl\JobPipeline\JobPipeline;
use Stancl\Tenancy\Events;
use Stancl\Tenancy\Events\InitializingTenancy;
use Stancl\Tenancy\Jobs;
use Stancl\Tenancy\Listeners;
use Stancl\Tenancy\Middleware;
use Stancl\Tenancy\Tenancy;


class TenancyServiceProvider extends ServiceProvider
{
    // By default, no namespace is used to support the callable array syntax.
    public static string $controllerNamespace = '';

    public function events()
    {
        return [
            // Tenant events
            Events\CreatingTenant::class => [],
            Events\TenantCreated::class => [
                JobPipeline::make([
                    Jobs\CreateDatabase::class,
                    Jobs\MigrateDatabase::class,
                    Jobs\SeedDatabase::class,

                    // Your own jobs to prepare the tenant.
                    // Provision API keys, create S3 buckets, anything you want!

                ])->send(function (Events\TenantCreated $event) {
                    return $event->tenant;
                })->shouldBeQueued(false), // `false` by default, but you probably want to make this `true` for production.
            ],
            Events\SavingTenant::class => [],
            Events\TenantSaved::class => [],
            Events\UpdatingTenant::class => [],
            Events\TenantUpdated::class => [],
            Events\DeletingTenant::class => [],
            Events\TenantDeleted::class => [
                JobPipeline::make([
                    Jobs\DeleteDatabase::class,
                    \App\Jobs\CleanupDeletedTenant::class,
                ])->send(function (Events\TenantDeleted $event) {
                    return $event->tenant;
                })->shouldBeQueued(false), // `false` by default, but you probably want to make this `true` for production.
            ],

            // Domain events
            Events\CreatingDomain::class => [],
            Events\DomainCreated::class => [],
            Events\SavingDomain::class => [],
            Events\DomainSaved::class => [],
            Events\UpdatingDomain::class => [],
            Events\DomainUpdated::class => [],
            Events\DeletingDomain::class => [],
            Events\DomainDeleted::class => [],

            // Database events
            Events\DatabaseCreated::class => [],
            Events\DatabaseMigrated::class => [],
            Events\DatabaseSeeded::class => [],
            Events\DatabaseRolledBack::class => [],
            Events\DatabaseDeleted::class => [],

            // Tenancy events
            Events\InitializingTenancy::class => [],
            Events\TenancyInitialized::class => [
                Listeners\BootstrapTenancy::class,
            ],

            Events\EndingTenancy::class => [],
            Events\TenancyEnded::class => [
                Listeners\RevertToCentralContext::class,
            ],

            Events\BootstrappingTenancy::class => [],
            Events\TenancyBootstrapped::class => [],
            Events\RevertingToCentralContext::class => [],
            Events\RevertedToCentralContext::class => [],

            // Resource syncing
            Events\SyncedResourceSaved::class => [
                Listeners\UpdateSyncedResource::class,
            ],

            // Fired only when a synced resource is changed in a different DB than the origin DB (to avoid infinite loops)
            Events\SyncedResourceChangedInForeignDatabase::class => [],
        ];
    }

    public function register()
    {
        $this->app->bind(\Filament\Actions\Imports\Models\Import::class, \App\Models\Tenant\Import::class);
        // Ganti resolver vendor dengan resolver custom Anda
        $this->app->bind(
            \Stancl\Tenancy\Resolvers\DomainTenantResolver::class,
            \App\Tenancy\CustomDomainTenantResolver::class
        );
    }

    public function boot()
    {
        $this->bootEvents();
        $this->mapRoutes();

        // Pastikan konteks tenant (koneksi DB, cache prefix, disk, dan config permission)
        // selalu ditutup saat lifecycle aplikasi berakhir agar tidak bocor ke request berikutnya.
        $this->app->terminating(function (): void {
            if (tenancy()->initialized) {
                tenancy()->end();
            }
        });

        // Bersihkan cache statis fitur tenant tiap awal job antrean agar perubahan limit/toggle
        // dari proses web langsung terbaca oleh worker queue yang berjalan terus-menerus.
        Event::listen(\Illuminate\Queue\Events\JobProcessing::class, fn () => \App\Models\Tenant::flushFeatureCache());

        $this->app->booted(function () {
            // app() dikenali IDE sebagai Illuminate\Foundation\Application (punya routesAreCached),
            // sedangkan $this->app bertipe contract Application yang tidak mendeklarasikannya.
            if (app()->routesAreCached()) {
                return; // The middleware is already part of the cached route.
            }
            Route::getRoutes()->refreshNameLookups();
            Route::getRoutes()->getByName('filament.imports.failed-rows.download')
                ->middleware([
                    Middleware\InitializeTenancyByDomain::class,
                    Middleware\PreventAccessFromCentralDomains::class,
                    \App\Http\Middleware\ScopeTenantSessions::class,
                    'auth:tenant',
                ]);
        });

        $this->makeTenancyMiddlewareHighestPriority();


        \Illuminate\Support\Facades\Event::listen(\Filament\Events\ServingFilament::class, function ()
        {
            if (\Filament\Facades\Filament::getCurrentPanel()?->getId() == 'tenant') {
                \Illuminate\Support\Facades\Auth::shouldUse('tenant');
            }
            else {
                \Illuminate\Support\Facades\Auth::shouldUse('web');
            }
        });


        Event::listen(\Stancl\Tenancy\Events\TenancyInitialized::class, function ($event) {

            // // Paksa model Spatie Permission pakai koneksi tenant
            // Permission::resolveConnectionUsing(fn () => 'tenant');
            // Role::resolveConnectionUsing(fn () => 'tenant');
            // Override config Spatie permission untuk tenant
            config([
                'permission.models.permission' => \App\Models\Tenant\Permission::class,
                'permission.models.role' => \App\Models\Tenant\Role::class,
                'permission.models.user' => \App\Models\Tenant\User::class,
                'permission.defaults.guard' => 'tenant',
            ]);
        });


        Event::listen(\Stancl\Tenancy\Events\TenancyBootstrapped::class, function () {
            config([
                'filesystems.disks.public.url' => '/tenancy/assets',
            ]);
            \Illuminate\Support\Facades\Storage::forgetDisk('public');

            if ($primary = tenant_primary_color()) {
                \Filament\Support\Facades\FilamentColor::register([
                    'primary' => $primary,
                ]);
            }
        });

        Event::listen(\Stancl\Tenancy\Events\RevertedToCentralContext::class, function () {
            config([
                'filesystems.disks.public.url' => rtrim((string) config('app.url'), '/') . '/storage',
            ]);
            \Illuminate\Support\Facades\Storage::forgetDisk('public');

            \Filament\Support\Facades\FilamentColor::register([
                'primary' => \Filament\Support\Colors\Color::Amber,
            ]);
        });

        Event::listen(InitializingTenancy::class, function (InitializingTenancy $event) {
            $tenant = $event->tenancy->tenant;

            config([
                'cache.prefix' => 'tenant_' . $tenant->id . '_',
            ]);

            app(\Spatie\Permission\PermissionRegistrar::class)
                ->forgetCachedPermissions();
        });
    }

    protected function bootEvents()
    {
        foreach ($this->events() as $event => $listeners) {
            foreach ($listeners as $listener) {
                if ($listener instanceof JobPipeline) {
                    $listener = $listener->toListener();
                }

                Event::listen($event, $listener);
            }
        }
    }

    protected function mapRoutes()
    {
        $this->app->booted(function () {
            if (file_exists(base_path('routes/tenant.php'))) {
                Route::namespace(static::$controllerNamespace)
                    ->group(base_path('routes/tenant.php'));
            }
        });
    }

    protected function makeTenancyMiddlewareHighestPriority()
    {
        $tenancyMiddleware = [
            // Even higher priority than the initialization middleware
            Middleware\PreventAccessFromCentralDomains::class,

            Middleware\InitializeTenancyByDomain::class,
            Middleware\InitializeTenancyBySubdomain::class,
            Middleware\InitializeTenancyByDomainOrSubdomain::class,
            Middleware\InitializeTenancyByPath::class,
            Middleware\InitializeTenancyByRequestData::class,
        ];

        $router = $this->app->make(\Illuminate\Routing\Router::class);
        $router->middlewarePriority = array_values(
            array_unique(
                array_merge($tenancyMiddleware, $router->middlewarePriority)
            )
        );
    }
}
