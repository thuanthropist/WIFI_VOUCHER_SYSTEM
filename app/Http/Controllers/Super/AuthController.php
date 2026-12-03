<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\SuperAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Sign in to the control center: its own guard, separate from WiFi business accounts. */
class AuthController extends Controller
{
    public function show(): View
    {
        return view('super.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        if (! Auth::guard('super')->attempt($credentials)) {
            SuperAuditLog::record('login.failed', null, ['email' => $credentials['email']]);

            throw ValidationException::withMessages(['email' => 'These credentials do not match a platform admin.']);
        }

        $request->session()->regenerate();
        Auth::guard('super')->user()->update(['last_login_at' => now()]);
        SuperAuditLog::record('login');

        return redirect()->intended(route('super.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        SuperAuditLog::record('logout');
        Auth::guard('super')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('super.login');
    }
}
