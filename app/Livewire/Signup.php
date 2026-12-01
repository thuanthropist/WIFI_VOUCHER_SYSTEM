<?php

namespace App\Livewire;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * A WiFi owner joins the platform: creates their business (tenant) and its
 * first admin, starting a free trial. Staff are added later by that admin.
 */
#[Layout('layouts.guest')]
class Signup extends Component
{
    public string $business = '';

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register()
    {
        $key = 'signup:'.request()->ip();
        abort_if(RateLimiter::tooManyAttempts($key, 5), 429);
        RateLimiter::hit($key, 3600);

        $data = $this->validate([
            'business' => 'required|string|max:120',
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'regex:/^(0|255)[67]\d{8}$/'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'name' => $data['business'],
                'slug' => $this->uniqueSlug($data['business']),
                'phone' => $data['phone'],
                'paid_until' => now()->addDays(config('services.subscription.trial_days')),
            ]);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'admin',
                'is_active' => true,
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            return $user;
        });

        Auth::login($user);
        session()->regenerate();

        return $this->redirectRoute('admin.dashboard');
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'wifi';
        $slug = $base;

        for ($i = 2; Tenant::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    public function render()
    {
        return view('livewire.signup');
    }
}
