<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view. With business subdomains on, the main domain asks
     * which business instead: each owner signs in at their own address.
     */
    public function create(): View
    {
        return self::onMainDomain() ? view('auth.find-business') : view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        if (self::onMainDomain()) {
            return redirect()->route('login');
        }

        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /** Main domain: "lynx", "lynx.wifi.example.com" or a pasted link all lead to that business's sign-in page. */
    public function find(Request $request): RedirectResponse
    {
        $input = strtolower(trim($request->validate(['business' => 'required|string|max:255'])['business']));
        $domain = (string) config('app.tenant_domain');
        $host = (string) parse_url(str_contains($input, '://') ? $input : "http://{$input}", PHP_URL_HOST);
        $slug = $domain && str_ends_with($host, ".{$domain}") ? substr($host, 0, -strlen(".{$domain}")) : $host;

        $tenant = Tenant::where('slug', $slug)->first();

        return $tenant
            ? redirect()->away($tenant->url('/login'))
            : back()->withInput()->withErrors(['business' => __("We can't find a business at that address.")]);
    }

    /**
     * One-time link from sign-up on the main domain: signs the new owner in at their
     * own address (sessions don't cross subdomains). Signed, 5 minutes, single use.
     */
    public function welcome(Request $request, User $user): RedirectResponse
    {
        $host = $request->attributes->get('host_tenant');
        abort_unless($host && $user->tenant_id === $host->id, 403);
        abort_unless(Cache::add('welcome-link:'.sha1((string) $request->query('signature')), true, now()->addMinutes(10)), 403);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }

    private static function onMainDomain(): bool
    {
        return config('app.tenant_domain') && ! request()->attributes->has('host_tenant');
    }
}
