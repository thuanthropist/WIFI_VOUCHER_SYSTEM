<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Control center pages under /super/businesses/{tenant}/...: work on that business's data. */
class SuperTenantScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->route('tenant');

        if (! $tenant instanceof Tenant) {
            $tenant = Tenant::findOrFail($tenant);
        }

        Tenant::setCurrent($tenant);

        return $next($request);
    }
}
