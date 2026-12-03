<?php

namespace App\Livewire;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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

        $user = Tenant::openBusiness($data['business'], $data['phone'], $data['name'], $data['email'], $data['password']);

        if (config('app.tenant_domain')) { // sign in at their own address, not here
            return $this->redirect($user->tenant->url(
                URL::temporarySignedRoute('login.welcome', now()->addMinutes(5), ['user' => $user->id], absolute: false)
            ));
        }

        Auth::login($user);
        session()->regenerate();

        return $this->redirectRoute('admin.dashboard');
    }

    public function render()
    {
        return view('livewire.signup');
    }
}
