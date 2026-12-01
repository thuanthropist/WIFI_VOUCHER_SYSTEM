<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Limits every query in the admin panel to the signed-in user's own tenant. */
class SetCurrentTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = $request->user()?->tenant;

        abort_unless($tenant, 403, 'Your account is not linked to a business.');

        Tenant::setCurrent($tenant);

        return $next($request);
    }
}
