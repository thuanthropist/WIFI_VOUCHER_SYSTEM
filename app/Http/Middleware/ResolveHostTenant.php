<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * With TENANT_DOMAIN set (e.g. wifi.co.tz), each business has its own address:
 * cafe.wifi.co.tz/portal sells for "cafe" without ?site=, and its staff sign in
 * there. Unknown subdomains are 404; the control center and sign-up stay on
 * the main domain only.
 */
class ResolveHostTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = self::fromHost($request->getHost());

        if ($tenant === false) {
            return $next($request); // main domain, or subdomains not in use
        }

        abort_unless($tenant, 404);
        abort_if($request->is('super', 'super/*', 'signup'), 404);

        $request->attributes->set('host_tenant', $tenant);

        return $next($request);
    }

    /** Tenant for "slug.TENANT_DOMAIN", null for an unknown slug, false when the host is not a business subdomain. */
    public static function fromHost(string $host): Tenant|null|false
    {
        $domain = config('app.tenant_domain');

        if (! $domain || ! str_ends_with($host, '.'.$domain)) {
            return false;
        }

        $slug = substr($host, 0, -strlen('.'.$domain));

        return $slug === 'www' || str_contains($slug, '.') ? false : Tenant::where('slug', $slug)->first();
    }
}
