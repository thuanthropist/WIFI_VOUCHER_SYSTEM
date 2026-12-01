<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A business that may not sell gets a "suspended" page instead of its admin.
 * Unpaid: its admins can still open Billing and pay to reopen.
 * Suspended by the platform: nothing but signing out, until reactivated.
 */
class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Tenant::current();

        if (! $tenant || $tenant->canSell()) {
            return $next($request);
        }

        $unpaid = $tenant->status === 'active';
        $isAdmin = $request->user()?->isAdmin();

        // shortcut: Livewire actions pass so the Billing page can work; other pages are blocked on load, which is where their actions come from.
        if ($unpaid && $isAdmin && ($request->routeIs('admin.billing') || $request->is('livewire/*'))) {
            return $next($request);
        }

        return response()->view('suspended', ['tenant' => $tenant, 'unpaid' => $unpaid, 'isAdmin' => $isAdmin], 403);
    }
}
