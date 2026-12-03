<?php

use App\Http\Controllers\ProfileController;
use App\Livewire\Admin\Clients\Index as AdminClients;
use App\Livewire\Admin\Dashboard as AdminDashboard;
use App\Livewire\Admin\Plans\Index as AdminPlans;
use App\Livewire\Admin\Settings\Index as AdminSettings;
use App\Livewire\Admin\Sites\Index as AdminSites;
use App\Livewire\Admin\Users\Index as AdminUsers;
use App\Livewire\Admin\Vouchers\Index as AdminVouchers;
use Illuminate\Support\Facades\Route;

// Main domain: the public page about the platform. A business's own address goes straight to its portal.
Route::get('/', function () {
    if (request()->attributes->has('host_tenant')) {
        return redirect()->route('portal.home');
    }

    if (in_array(request('lang'), ['sw', 'en'], true)) {
        session(['home_lang' => request('lang')]);
    }
    app()->setLocale(session('home_lang', 'sw')); // Swahili first: the market is Tanzania

    return view('home', [
        'plans' => \App\Models\SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get(),
        'fallbackPrice' => (int) config('services.subscription.price_per_site'),
        'fallbackTrial' => (int) config('services.subscription.trial_days'),
    ]);
})->name('home');

// WiFi owners sign up for the platform (free trial, then a monthly fee per site).
Route::middleware(['guest', 'throttle:5,1'])->get('/signup', \App\Livewire\Signup::class)->name('signup');

// Captive portal: the page a site's router redirects unauthenticated
// clients to. The router is expected to append ?site=<radius_nas_ip> (or
// the numeric Site id) so the correct plan list / branding can be shown.
Route::get('/portal', function () {
    return view('portal.index');
})->name('portal.home');

// Breeze's auth controllers all fall back to route('dashboard') when there is
// no "intended" URL to return to — redirecting it straight into the admin
// panel means every post-login/register/verify path lands on /admin instead
// of Laravel's default scaffold page.
Route::get('/dashboard', fn () => new \Illuminate\Http\RedirectResponse(route('admin.dashboard')))
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'tenant', 'tenant.active'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', AdminDashboard::class)->name('dashboard');
    Route::get('/plans', AdminPlans::class)->name('plans.index');
    Route::get('/sites', AdminSites::class)->name('sites.index');
    Route::get('/vouchers', AdminVouchers::class)->name('vouchers.index');
    Route::get('/clients', AdminClients::class)->name('clients.index');
    Route::get('/vouchers/print', \App\Http\Controllers\PrintVouchersController::class)->name('vouchers.print');

    Route::middleware('admin')->group(function () {
        Route::get('/users', AdminUsers::class)->name('users.index');
        Route::get('/settings', AdminSettings::class)->name('settings.index');
        Route::get('/billing', \App\Livewire\Admin\Billing::class)->name('billing');
    });

});

// --- Control center: the platform owner, own guard and login, never a WiFi business account ---
Route::prefix('super')->name('super.')->middleware('super.ip')->group(function () {
    Route::middleware('guest:super')->group(function () {
        Route::get('login', [\App\Http\Controllers\Super\AuthController::class, 'show'])->name('login');
        Route::post('login', [\App\Http\Controllers\Super\AuthController::class, 'login'])->middleware('throttle:5,1,super-login')->name('login.store');
    });

    // Signed in, second step not necessarily done yet.
    Route::middleware('auth:super')->group(function () {
        Route::post('logout', [\App\Http\Controllers\Super\AuthController::class, 'logout'])->name('logout');
        Route::controller(\App\Http\Controllers\Super\TwoFactorController::class)->prefix('two-factor')->name('2fa.')->group(function () {
            Route::get('setup', 'setup')->name('setup');
            Route::post('confirm', 'confirm')->middleware('throttle:10,1,super-2fa-confirm')->name('confirm');
            Route::get('challenge', 'challenge')->name('challenge');
            Route::post('verify', 'verify')->middleware('throttle:5,1,super-2fa-verify')->name('verify');
        });
    });

    Route::middleware(['auth:super', 'super.2fa'])->group(function () {
        Route::get('/', \App\Livewire\Super\Dashboard::class)->name('dashboard');
        Route::get('settings', \App\Livewire\Super\Settings::class)->name('settings');
        Route::get('businesses', \App\Livewire\Super\Tenants::class)->name('tenants');
        Route::get('audit', \App\Livewire\Super\AuditLog::class)->name('audit');
        Route::get('plans', \App\Livewire\Super\Plans::class)->name('plans');
        Route::get('invoices', \App\Livewire\Super\Invoices::class)->name('invoices');
        Route::get('team', \App\Livewire\Super\Team::class)->name('team');

        // Manage everything of one business, with the same pages its own admins use.
        Route::prefix('businesses/{tenant}')->name('tenants.')->middleware('super.tenant')->group(function () {
            Route::get('/', \App\Livewire\Super\TenantShow::class)->name('show');
            Route::get('dashboard', AdminDashboard::class)->name('dashboard');
            Route::get('plans', AdminPlans::class)->name('plans');
            Route::get('sites', AdminSites::class)->name('sites');
            Route::get('vouchers', AdminVouchers::class)->name('vouchers');
        Route::get('clients', AdminClients::class)->name('clients');
            Route::get('vouchers/print', \App\Http\Controllers\PrintVouchersController::class)->name('vouchers.print');
            Route::get('users', AdminUsers::class)->name('users');
            Route::get('settings', AdminSettings::class)->name('settings');
        });
    });
});

// Leave "open as owner": signs out of the business only; the control center session stays.
Route::post('/impersonate/stop', function (\Illuminate\Http\Request $request) {
    \App\Models\SuperAuditLog::record('tenant.left_owner_view', $request->user()?->tenant);
    \Illuminate\Support\Facades\Auth::guard('web')->logoutCurrentDevice(); // not logout(): that would reset the owner's remember-me
    $request->session()->forget('impersonated_by');

    return new \Illuminate\Http\RedirectResponse(route('super.tenants'));
})->middleware(['auth', 'auth:super', 'super.2fa'])->name('impersonate.stop');

require __DIR__.'/auth.php';
