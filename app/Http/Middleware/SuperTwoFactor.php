<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * The control center needs a second step: super admins must set up an
 * authenticator app (when required) and pass a code once per session.
 */
class SuperTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('super')->user();

        if (! $admin->hasTwoFactor()) {
            return config('auth.super_two_factor') ? redirect()->route('super.2fa.setup') : $next($request);
        }

        if ($request->session()->get('super_2fa_passed') !== true) {
            return redirect()->route('super.2fa.challenge');
        }

        return $next($request);
    }
}
