<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Control center > Settings > Maintenance: every portal and business admin
 * shows the message. The control center itself, signed-in super admins and
 * payment webhooks (API routes) keep working, so no money is lost.
 */
class PlatformMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Setting::get('maintenance_on') !== '1' || $request->is('super', 'super/*') || Auth::guard('super')->check()) {
            return $next($request);
        }

        return response()->view('maintenance', ['message' => Setting::get('maintenance_message')], 503);
    }
}
