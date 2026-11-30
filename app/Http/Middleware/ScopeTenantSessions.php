<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Stancl\Tenancy\Exceptions\TenancyNotInitializedException;
use Stancl\Tenancy\Middleware\ScopeSessions;

class ScopeTenantSessions extends ScopeSessions
{
    public function handle(Request $request, Closure $next)
    {
        if (! tenancy()->initialized) {
            throw new TenancyNotInitializedException('Tenancy needs to be initialized before the session scoping middleware is executed');
        }

        $currentTenantKey = tenant()->getTenantKey();
        $sessionTenantKey = $request->session()->get(static::$tenantIdKey);

        if ($sessionTenantKey !== null && (string) $sessionTenantKey !== (string) $currentTenantKey) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put(static::$tenantIdKey, $currentTenantKey);

            if ($request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect()->to($request->fullUrl());
            }

            return $next($request);
        }

        $request->session()->put(static::$tenantIdKey, $currentTenantKey);

        return $next($request);
    }
}
