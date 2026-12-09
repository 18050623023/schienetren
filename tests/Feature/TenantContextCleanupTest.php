<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Stancl\Tenancy\Events\TenancyEnded;
use Tests\TestCase;

class TenantContextCleanupTest extends TestCase
{
    public function test_application_termination_ends_an_initialized_tenant_context(): void
    {
        $tenant = new Tenant;
        $tenant->id = 'context-cleanup';
        $tenant->setInternal('db_name', 'context-cleanup.sqlite');

        tenancy()->initialize($tenant);

        $this->assertTrue(tenancy()->initialized);
        $this->assertSame('tenant', DB::getDefaultConnection());

        $this->app->terminate();

        $this->assertFalse(tenancy()->initialized);
        $this->assertNull(tenancy()->tenant);
        $this->assertSame(config('tenancy.database.central_connection'), DB::getDefaultConnection());
        $this->assertArrayNotHasKey('tenant', DB::getConnections());
    }

    public function test_application_termination_leaves_central_context_unchanged(): void
    {
        $ended = 0;

        Event::listen(TenancyEnded::class, function () use (&$ended): void {
            $ended++;
        });

        $this->app->terminate();

        $this->assertSame(0, $ended);
        $this->assertFalse(tenancy()->initialized);
        $this->assertSame(config('tenancy.database.central_connection'), DB::getDefaultConnection());
    }
}
